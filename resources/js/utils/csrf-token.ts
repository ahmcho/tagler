/** The CSRF token that Laravel puts in a cookie. Send it as the `X-XSRF-TOKEN` header. */
export function csrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}
