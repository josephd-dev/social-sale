import React, {
    createContext,
    useContext,
    useEffect,
    useRef,
    useState,
} from "react";
import axios from "axios";
import { notifications } from "@mantine/notifications";
import debounce from "lodash.debounce";

const AppContext = createContext();
export const AppProvider = ({ children }) => {
    const [searchQuery, setSearchQuery] = useState("");
    const [loading, setLoading] = useState(false);
    const [message, setMessage] = useState("");
    const abortControllerRef = useRef(null);
    const commentSubmitBtnRef = useRef(null);

    useEffect(() => {
        const handleSearchProduct = (event) => {
            const query = event.detail.query;
            setSearchQuery(query);
        };

        const handleKeyPress = (event) => {
            if (event.key === "Enter") {
                debouncedSearch(searchQuery);
            }
        };

        window.addEventListener("searchProduct", handleSearchProduct);

        const inputElement = document.getElementById("searchQuery");
        inputElement.addEventListener("keydown", handleKeyPress);

        return () => {
            window.removeEventListener("searchProduct", handleSearchProduct);
            inputElement.removeEventListener("keydown", handleKeyPress);
        };
    }, [searchQuery]);

    const searchProduct = async (query) => {
        console.log("searchProduct", query);
        if (abortControllerRef.current) {
            abortControllerRef.current.abort();
        }

        const controller = new AbortController();
        abortControllerRef.current = controller;
        if (query.trim() === "") {
            return;
        }

        setLoading(true);
        try {
            const res = await axios.get("/search-product", {
                params: { sku: query },
                signal: controller.signal,
            });

            const { message, data } = res.data;

            if (message === "This product does not have any tags.") {
                notifications.show({
                    title: "No Tags",
                    message: message,
                    color: "yellow",
                    position: "top-left",
                });
            } else {
                if (data?.shortestTag) {
                    notifications.show({
                        title: "Tag: " + data.shortestTag,
                        position: "top-left",
                    });
                }
                notifications.show({
                    title: "Product SKU Found! It has been copied to clipboard.",
                    color: "green",
                });
                setMessage(message);
                setTimeout(() => {
                    if (commentSubmitBtnRef?.current) {
                        commentSubmitBtnRef.current.click();
                        document.getElementById("searchQuery")?.focus();
                    }
                }, 400);

                try {
                    await navigator.clipboard.writeText(message);
                } catch (err) {
                    notifications.show({
                        title: "Clipboard Copy Failed",
                        message:
                            "Failed to copy to clipboard. Please copy manually.",
                        color: "orange",
                    });
                    prompt("Copy this product message manually:", message);
                }
            }
        } catch (error) {
            console.log(error);
            if (error.response && error.response.status === 404) {
                notifications.show({
                    title: "Product Not Found",
                    message: "No product found with this SKU.",
                    color: "red",
                });
            } else if (error.name !== "CanceledError") {
                notifications.show({
                    title: "Error",
                    message:
                        "An error occurred while searching for the product.",
                    color: "red",
                });
                setSearchQuery("");
            }
        } finally {
            const resetEvent = new CustomEvent("resetSearchField");
            window.dispatchEvent(resetEvent);
            setLoading(false);
        }
    };

    const debouncedSearch = debounce((query) => searchProduct(query), 1500);

    return (
        <AppContext.Provider value={{ message, commentSubmitBtnRef }}>
            {children}
        </AppContext.Provider>
    );
};

export const useAppContext = () => {
    return useContext(AppContext);
};
