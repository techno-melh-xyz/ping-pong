// Keep app assets and routes under the configured Vite deployment prefix.
// The original relative base ("./") is used by the desktop and root web builds.
const viteBase = import.meta.env.BASE_URL;
export const siteBase = viteBase.startsWith("/") && !viteBase.startsWith("//")
    ? viteBase.replace(/\/+$/, "") + "/"
    : "/";

/** @param {string} url */
export function sitePath(url) {
    if (!url.startsWith("/") || url.startsWith("//") || siteBase === "/") return url;
    if (url === siteBase.slice(0, -1) || url.startsWith(siteBase)) return url;
    return siteBase.slice(0, -1) + url;
}

/** @param {string} pathname */
export function siteRoute(pathname) {
    if (siteBase === "/") return pathname;
    if (pathname === siteBase.slice(0, -1)) return "/";
    return pathname.startsWith(siteBase) ? "/" + pathname.slice(siteBase.length) : pathname;
}
