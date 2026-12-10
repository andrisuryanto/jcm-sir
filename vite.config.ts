import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import react from "@vitejs/plugin-react";
import tailwindcss from "@tailwindcss/vite";
import path from "path";

export default defineConfig({
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.tsx"],
            refresh: true,
            detectTls: "jcm-consup.test",
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        host: "vite.jcm-consup.test",
    },

    resolve: {
        alias: {
            "@": path.resolve(import.meta.dirname, "resources/js"),
        },
        extensions: [".js", ".ts", ".jsx", ".tsx"],
    },
});
