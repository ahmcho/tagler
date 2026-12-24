let backendPath = 'admin';

/** Sets the first path segment of the admin panel. It comes from the `backend_path` setting. */
export const setBackendPath = (path: string) => {
    backendPath = path;
};

/** Turns an `/admin/...` URL from Wayfinder into the real one. vite.config.ts adds this call to the generated files. */
export const backendUrl = (url: string) =>
    url.replace(/^\/admin(?=[/?#]|$)/, () => `/${backendPath}`);
