import "./bootstrap";
import Alpine from "alpinejs";

import React from "react";
import { createInertiaApp } from "@inertiajs/react";
import { createRoot } from "react-dom/client";
import { MantineProvider } from "@mantine/core";

window.Alpine = Alpine;

Alpine.start();
try {
    console.log("Initializing Inertia App");
    createInertiaApp({
        id: "app",
        resolve: (name) => {
            console.log("name: ", name);
            const pages = import.meta.glob("./Pages/**/*.jsx", { eager: true });
            return pages[`./Pages/${name}.jsx`];
        },
        setup({ el, App, props }) {
            createRoot(el).render(
                <MantineProvider theme={{ colorScheme: "dark" }}>
                    <App {...props} />
                </MantineProvider>
            );
        },
    });
} catch (error) {
    console.log("error in init inertia: ", error);
}
