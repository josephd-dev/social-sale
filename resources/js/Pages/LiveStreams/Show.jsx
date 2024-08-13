// import { usePage } from "@inertiajs/react";
// import React, { useEffect, useState, useRef } from "react";
// import "@mantine/core/styles.css";
// import { Badge, Card, Button, TextInput, ActionIcon } from "@mantine/core";
// import echo from "../../echo";
// import axios from "axios";
// import { notifications } from "@mantine/notifications";
// import { IconSearch } from "@tabler/icons-react";

// const Show = () => {
//     const [comments, setComments] = useState([]);
//     const [newComment, setNewComment] = useState("");
//     const [hasMore, setHasMore] = useState(true);
//     const [searchQuery, setSearchQuery] = useState("");
//     const [loading, setLoading] = useState(false);
//     const [sendMessageLoading, setSendMessageLoading] = useState(false);
//     const commentsEndRef = useRef(null);
//     const { props } = usePage();
//     const currentLiveStreams = props.current_live_streams;

//     useEffect(() => {
//         if (currentLiveStreams && currentLiveStreams.comments) {
//             setComments(currentLiveStreams.comments);
//         }
//     }, [currentLiveStreams]);

//     useEffect(() => {
//         echo.channel(`my-channel`).listen(".comment.posted", (event) => {
//             setComments((prevComments) => [...prevComments, event.comment]);
//         });
//     }, []);

//     useEffect(() => {
//         if (commentsEndRef.current) {
//             commentsEndRef.current.scrollIntoView({ behavior: "smooth" });
//         }
//     }, [comments]);

//     const loadMoreComments = async () => {};

//     const handleScroll = (e) => {
//         if (e.target.scrollTop === 0 && hasMore) {
//             loadMoreComments();
//         }
//     };

//     const handleAddComment = async (e) => {
//         e.preventDefault();
//         setSendMessageLoading(true);
//         try {
//             const res = await axios.post(
//                 `/post-comment/${currentLiveStreams?.id}`,
//                 {
//                     message: newComment,
//                 }
//             );
//             if (!res.data.error) {
//                 setNewComment("");
//             } else {
//                 notifications.show({
//                     title: "Error",
//                     message: res.data.message,
//                     color: "red",
//                 });
//             }
//         } catch (error) {
//             console.log(error);
//             notifications.show({
//                 title: "Error",
//                 message: "An error occurred while posting the comment.",
//                 color: "red",
//             });
//         } finally {
//             setSendMessageLoading(false);
//         }
//     };

//     const handleSearch = async (e) => {
//         e.preventDefault();
//         setLoading(true);
//         try {
//             const res = await axios.get("/search-product", {
//                 params: { sku: searchQuery },
//             });

//             const { message } = res.data;

//             if (message.includes("Comment")) {
//                 notifications.show({
//                     title: "Product Found",
//                     message: message,
//                     color: "green",
//                 });
//                 setNewComment(message);
//                 // handleAddComment(message);
//             } else {
//                 notifications.show({
//                     title: "No Tags",
//                     message: "This product does not have any tags.",
//                     color: "yellow",
//                 });
//             }
//         } catch (error) {
//             if (error.response && error.response.status === 404) {
//                 notifications.show({
//                     title: "Product Not Found",
//                     message: "No product found with this SKU.",
//                     color: "red",
//                 });
//             } else {
//                 notifications.show({
//                     title: "Error",
//                     message:
//                         "An error occurred while searching for the product.",
//                     color: "red",
//                 });
//                 setSearchQuery("");
//             }
//         } finally {
//             setLoading(false);
//         }
//     };

//     return (
//         <div className="py-12 flex w-full justify-center items-center">
//             <Card
//                 withBorder
//                 shadow="sm"
//                 radius="md"
//                 maw={600}
//                 className="w-full"
//             >
//                 <Card.Section withBorder py="md" px="lg" mb={16}>
//                     <div className="flex justify-between items-center">
//                         <div className="flex items-center gap-4">
//                             <h2 className="text-xl font-bold">Live Stream</h2>{" "}
//                             <Badge color="green">Live</Badge>
//                         </div>
//                         <form
//                             onSubmit={handleSearch}
//                             className="flex items-center gap-2"
//                         >
//                             <TextInput
//                                 value={searchQuery}
//                                 onChange={(e) => setSearchQuery(e.target.value)}
//                                 placeholder="Search product by SKU...."
//                                 className="w-[90%]"
//                                 size="sm"
//                             />
//                             <ActionIcon
//                                 type="submit"
//                                 size="lg"
//                                 loading={loading}
//                             >
//                                 <IconSearch stroke={2} />
//                             </ActionIcon>
//                         </form>
//                     </div>
//                 </Card.Section>
//                 <div
//                     onScroll={handleScroll}
//                     className="flex-1 justify-end overflow-y-auto mb-4 space-y-2"
//                     style={{ minHeight: "400px", maxHeight: "500px" }}
//                 >
//                     {comments.map((comment) => (
//                         <div
//                             key={comment.id}
//                             className="p-2 border rounded bg-gray-100 flex justify-between items-end"
//                         >
//                             <div>
//                                 <div className="text-sm font-bold">
//                                     {comment.commenter}
//                                 </div>
//                                 <div className="text-sm">{comment.message}</div>
//                             </div>
//                             <div className="text-xs text-gray-500">
//                                 {new Date(comment.created_at).toLocaleString()}
//                             </div>
//                         </div>
//                     ))}
//                     <div ref={commentsEndRef} />
//                 </div>
//                 <form onSubmit={handleAddComment} className="flex items-center">
//                     <TextInput
//                         value={newComment}
//                         onChange={(e) => setNewComment(e.target.value)}
//                         placeholder="Type a comment..."
//                         className="flex-1 mr-2"
//                         size="sm"
//                     />
//                     <Button
//                         // onClick={handleAddComment}
//                         type="submit"
//                         size="sm"
//                         loading={sendMessageLoading}
//                     >
//                         Send
//                     </Button>
//                 </form>
//             </Card>
//         </div>
//     );
// };

// export default Show;

import { usePage } from "@inertiajs/react";
import React, { useEffect, useState, useRef } from "react";
import "@mantine/core/styles.css";
import { Badge, Card, Button, TextInput, ActionIcon } from "@mantine/core";
import echo from "../../echo";
import axios from "axios";
import { notifications } from "@mantine/notifications";
import { IconSearch } from "@tabler/icons-react";
import debounce from "lodash.debounce";

const Show = () => {
    const [comments, setComments] = useState([]);
    const [newComment, setNewComment] = useState("");
    const [hasMore, setHasMore] = useState(true);
    const [searchQuery, setSearchQuery] = useState("");
    const [loading, setLoading] = useState(false);
    const [sendMessageLoading, setSendMessageLoading] = useState(false);
    const commentsEndRef = useRef(null);
    const { props } = usePage();
    const currentLiveStreams = props.current_live_streams;

    const abortControllerRef = useRef(null);

    useEffect(() => {
        if (currentLiveStreams && currentLiveStreams.comments) {
            setComments(currentLiveStreams.comments);
        }
    }, [currentLiveStreams]);

    useEffect(() => {
        echo.channel(`my-channel`).listen(".comment.posted", (event) => {
            setComments((prevComments) => [...prevComments, event.comment]);
        });
    }, []);

    useEffect(() => {
        if (commentsEndRef.current) {
            commentsEndRef.current.scrollIntoView({ behavior: "smooth" });
        }
    }, [comments]);

    const loadMoreComments = async () => {};

    const handleScroll = (e) => {
        if (e.target.scrollTop === 0 && hasMore) {
            loadMoreComments();
        }
    };

    const handleAddComment = async (e) => {
        e.preventDefault();
        setSendMessageLoading(true);
        try {
            const res = await axios.post(
                `/post-comment/${currentLiveStreams?.id}`,
                {
                    message: newComment,
                }
            );
            if (!res.data.error) {
                setNewComment("");
            } else {
                notifications.show({
                    title: "Error",
                    message: res.data.message,
                    color: "red",
                });
            }
        } catch (error) {
            console.log(error);
            notifications.show({
                title: "Error",
                message: "An error occurred while posting the comment.",
                color: "red",
            });
        } finally {
            setSendMessageLoading(false);
        }
    };

    const searchProduct = async (query) => {
        if (abortControllerRef.current) {
            abortControllerRef.current.abort();
        }

        const controller = new AbortController();
        abortControllerRef.current = controller;

        setLoading(true);
        try {
            const res = await axios.get("/search-product", {
                params: { sku: query },
                signal: controller.signal,
            });

            const { message } = res.data;

            if (message.includes("Comment")) {
                notifications.show({
                    title: "Product Found",
                    message: message,
                    color: "green",
                });
                setNewComment(message);
                // handleAddComment(message);
            } else {
                notifications.show({
                    title: "No Tags",
                    message: "This product does not have any tags.",
                    color: "yellow",
                });
            }
        } catch (error) {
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
            setLoading(false);
        }
    };

    const debouncedSearch = debounce((query) => searchProduct(query), 300);

    const handleSearchChange = (e) => {
        setSearchQuery(e.target.value);
        debouncedSearch(e.target.value);
    };

    return (
        <div className="py-12 flex w-full justify-center items-center">
            <Card
                withBorder
                shadow="sm"
                radius="md"
                maw={600}
                className="w-full"
            >
                <Card.Section withBorder py="md" px="lg" mb={16}>
                    <div className="flex justify-between items-center flex-col md:flex-row">
                        <div className="flex flex-row items-center gap-4">
                            <h2 className="text-xl font-bold">Live Stream</h2>{" "}
                            <Badge color="green">Live</Badge>
                        </div>
                        <form
                            onSubmit={(e) => e.preventDefault()}
                            className="flex items-center gap-2 mt-4 md:mt-0"
                        >
                            <TextInput
                                value={searchQuery}
                                onChange={handleSearchChange}
                                placeholder="Search product by SKU...."
                                className="w-[90%]"
                                size="sm"
                            />
                            <ActionIcon size="lg" loading={loading}>
                                <IconSearch stroke={2} />
                            </ActionIcon>
                        </form>
                    </div>
                </Card.Section>
                <div
                    onScroll={handleScroll}
                    className="flex-1 justify-end overflow-y-auto mb-4 space-y-2"
                    style={{ minHeight: "400px", maxHeight: "500px" }}
                >
                    {comments.map((comment) => (
                        <div
                            key={comment.id}
                            className="p-2 border rounded bg-gray-100 flex justify-between items-end"
                        >
                            <div>
                                <div className="text-sm font-bold">
                                    {comment.commenter}
                                </div>
                                <div className="text-sm">{comment.message}</div>
                            </div>
                            <div className="text-xs text-gray-500">
                                {new Date(comment.created_at).toLocaleString()}
                            </div>
                        </div>
                    ))}
                    <div ref={commentsEndRef} />
                </div>
                <form onSubmit={handleAddComment} className="flex items-center">
                    <TextInput
                        value={newComment}
                        onChange={(e) => setNewComment(e.target.value)}
                        placeholder="Type a comment..."
                        className="flex-1 mr-2"
                        size="sm"
                    />
                    <Button
                        type="submit"
                        size="sm"
                        loading={sendMessageLoading}
                    >
                        Send
                    </Button>
                </form>
            </Card>
        </div>
    );
};

export default Show;
