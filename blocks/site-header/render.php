<?php
/**
 * Render callback for aamet/site-header.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$aamet_id = aamet_get_identity();
$aamet_ct = aamet_get_contact();
?>
<a class="skip" href="#main">Skip to main content</a>

<svg width="0" height="0" style="position:absolute" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
<defs>
<symbol id="i-search" viewBox="0 0 24 24"><path d="M10 2a8 8 0 1 0 4.9 14.3l5.4 5.4 1.4-1.4-5.4-5.4A8 8 0 0 0 10 2zm0 2a6 6 0 1 1 0 12 6 6 0 0 1 0-12z"/></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><path d="M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z"/></symbol>
<symbol id="i-car" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6z"/></symbol>
<symbol id="i-house" viewBox="0 0 24 24"><path d="M12 3l9 8h-3v9h-5v-6h-2v6H6v-9H3z"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z"/></symbol>
<symbol id="i-users" viewBox="0 0 24 24"><path d="M9 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm0 2c-3.3 0-6 1.8-6 4v2h12v-2c0-2.2-2.7-4-6-4zm8-2a3.5 3.5 0 1 0-3.5-3.5A3.5 3.5 0 0 0 17 11zm1 2.2c2.4.5 4 2 4 3.8v2h-4v-2a5 5 0 0 0-1.3-3.3 7 7 0 0 1 1.3-.5z"/></symbol>
<symbol id="i-book" viewBox="0 0 24 24"><path d="M6 2h13v18H6a3 3 0 0 0-3 3V5a3 3 0 0 1 3-3zm0 16h11V4H6a1 1 0 0 0-1 1v13.2A3 3 0 0 1 6 18zm2-11h7v2H8z"/></symbol>
<symbol id="i-bookopen" viewBox="0 0 24 24"><path d="M12 5c-2-1.5-5-2-8-2v16c3 0 6 .5 8 2 2-1.5 5-2 8-2V3c-3 0-6 .5-8 2zm0 2.2c1.6-1 3.8-1.5 6-1.7v11.8c-2.2.2-4.4.7-6 1.7zm-2 0v11.8c-1.6-1-3.8-1.5-6-1.7V5.5c2.2.2 4.4.7 6 1.7z"/></symbol>
<symbol id="i-headphones" viewBox="0 0 24 24"><path d="M12 3a9 9 0 0 0-9 9v7a2 2 0 0 0 2 2h3v-8H5v-1a7 7 0 0 1 14 0v1h-3v8h3a2 2 0 0 0 2-2v-7a9 9 0 0 0-9-9z"/></symbol>
<symbol id="i-video" viewBox="0 0 24 24"><path d="M3 5h13a2 2 0 0 1 2 2v3l4-3v10l-4-3v3a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zm6 3v8l6-4z"/></symbol>
<symbol id="i-archive" viewBox="0 0 24 24"><path d="M3 3h18v4H3zm1 6h16v12H4zm5 3v2h6v-2z"/></symbol>
<symbol id="i-news" viewBox="0 0 24 24"><path d="M4 3h14a2 2 0 0 1 2 2v14a2 2 0 0 0 2-2V8h2v11a4 4 0 0 1-4 4H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm2 4h10v2H6zm0 4h10v2H6zm0 4h7v2H6z"/></symbol>
<symbol id="i-scroll" viewBox="0 0 24 24"><path d="M6 2h12a3 3 0 0 1 3 3v2h-4V5a1 1 0 0 0-2 0v14a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3v-2h10v2a1 1 0 0 0 2 0V5a3 3 0 0 1 .6-1.8A3 3 0 0 0 6 2zm0 2a3 3 0 0 0-3 3v8h4V7a3 3 0 0 0-1-3z"/></symbol>
<symbol id="i-music" viewBox="0 0 24 24"><path d="M9 3v10.6A3.5 3.5 0 1 0 11 17V7l8-2v6.6A3.5 3.5 0 1 0 21 15V3z"/></symbol>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 21s-8-5.3-10-10a5.5 5.5 0 0 1 10-3.2A5.5 5.5 0 0 1 22 11c-2 4.7-10 10-10 10z"/></symbol>
<symbol id="i-phone" viewBox="0 0 24 24"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11 11 0 0 0 3.5.56 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11 11 0 0 0 .56 3.5 1 1 0 0 1-.25 1z"/></symbol>
<symbol id="i-mail" viewBox="0 0 24 24"><path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm9 7L4 7v10h16V7zm0-2l7.5-4h-15z"/></symbol>
<symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5z"/></symbol>
<symbol id="i-cal" viewBox="0 0 24 24"><path d="M7 2v2H4a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1h-3V2h-2v2H9V2zM5 9h14v11H5z"/></symbol>
<symbol id="i-file" viewBox="0 0 24 24"><path d="M6 2h9l5 5v15H6zm8 1.5V8h4.5zM8 12h8v2H8zm0 4h8v2H8z"/></symbol>
<symbol id="i-dl" viewBox="0 0 24 24"><path d="M12 3v10l3.5-3.5 1.4 1.4L12 15.8 7.1 10.9l1.4-1.4L12 13V3zM4 17h16v3H4z"/></symbol>
<symbol id="i-brief" viewBox="0 0 24 24"><path d="M9 3h6a1 1 0 0 1 1 1v2h5v14H3V6h5V4a1 1 0 0 1 1-1zm1 3h4V5h-4zM5 8v4h14V8zm0 6v4h14v-4z"/></symbol>
<symbol id="i-uplus" viewBox="0 0 24 24"><path d="M10 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5zm9-8v3h3v2h-3v3h-2v-3h-3V9h3V6z"/></symbol>
<symbol id="i-scales" viewBox="0 0 24 24"><path d="M11 2h2v3h7v2h-2.2l3 7a4 4 0 0 1-8 0l3-7H13v12h5v2H6v-2h5V7H8.2l3 7a4 4 0 0 1-8 0l3-7H4V5h7zM6.8 9.5L5 14h3.6zm10.4 0L15.4 14H19z"/></symbol>
<symbol id="i-baby" viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm-3.5 9A1.5 1.5 0 1 1 10 9.5 1.5 1.5 0 0 1 8.5 11zm7 0A1.5 1.5 0 1 1 17 9.5 1.5 1.5 0 0 1 15.5 11zM12 17a5 5 0 0 1-4.5-2.8l1.8-.9a3 3 0 0 0 5.4 0l1.8.9A5 5 0 0 1 12 17z"/></symbol>
<symbol id="i-wheel" viewBox="0 0 24 24"><path d="M12 2a2.5 2.5 0 1 1-2.5 2.5A2.5 2.5 0 0 1 12 2zm-1 5h2v5h5l3 8-1.9.7L16.6 14H11a2 2 0 0 1-2-2V8a1 1 0 0 1 2-1zm-2.5 3.2V12a4.5 4.5 0 1 0 6.3 6.3l.8 2A6.5 6.5 0 1 1 8.5 10.2z"/></symbol>
<symbol id="i-hand" viewBox="0 0 24 24"><path d="M12 21s-6-4-7.5-7.5A3.6 3.6 0 0 1 12 10a3.6 3.6 0 0 1 7.5 3.5C18 17 12 21 12 21zM3 3h2v6H3zm16 0h2v6h-2z"/></symbol>
<symbol id="i-brain" viewBox="0 0 24 24"><path d="M9 2a4 4 0 0 0-4 4 4 4 0 0 0-2 7 4 4 0 0 0 2 7 4 4 0 0 0 8 0V6a4 4 0 0 0-4-4zm6 0a4 4 0 0 1 4 4 4 4 0 0 1 2 7 4 4 0 0 1-2 7 4 4 0 0 1-8 0V6a4 4 0 0 1 4-4z"/></symbol>
<symbol id="i-braille" viewBox="0 0 24 24"><circle cx="7" cy="5" r="2"/><circle cx="7" cy="12" r="2"/><circle cx="7" cy="19" r="2"/><circle cx="16" cy="5" r="2"/><circle cx="16" cy="12" r="2" fill-opacity=".3"/><circle cx="16" cy="19" r="2" fill-opacity=".3"/></symbol>
<symbol id="i-palette" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0 0 20 2.5 2.5 0 0 0 2.5-2.5c0-.6-.2-1.1-.6-1.6-.3-.4-.5-.9-.5-1.4A2.5 2.5 0 0 1 16 14h2.5A3.5 3.5 0 0 0 22 10.5C22 5.8 17.5 2 12 2zM6.5 12A1.5 1.5 0 1 1 8 10.5 1.5 1.5 0 0 1 6.5 12zm3-4A1.5 1.5 0 1 1 11 6.5 1.5 1.5 0 0 1 9.5 8zm5 0A1.5 1.5 0 1 1 16 6.5 1.5 1.5 0 0 1 14.5 8zm3 4A1.5 1.5 0 1 1 19 10.5 1.5 1.5 0 0 1 17.5 12z"/></symbol>
<symbol id="i-mridangam" viewBox="0 0 24 24"><path d="M5 7c4.5-2 9.5-2 14 0v10c-4.5 2-9.5 2-14 0V7z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><ellipse cx="4.5" cy="12" rx="2.2" ry="5" fill="currentColor"/><ellipse cx="19.5" cy="12" rx="2.2" ry="5" fill="currentColor"/><path d="M8.5 6.5l2.5 11M12 6.2l2.5 11.6M15.5 6.5l-2.5 11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" fill="none"/></symbol>
<symbol id="i-veena" viewBox="0 0 24 24"><circle cx="7.5" cy="16.5" r="5" fill="currentColor"/><path d="M10.5 13.5L20 4" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" fill="none"/><path d="M17.5 3.5l1.5 1.5M19.5 5.5l1.5 1.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" fill="none"/><path d="M7.5 16.5L20 4" stroke="currentColor" stroke-width="1" fill="none"/></symbol>
<symbol id="i-chip" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M9 20h6M12 16v4" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/><rect x="9" y="6.5" width="6" height="6" rx="1" fill="currentColor"/><path d="M7 8h2M7 9.5h2M7 11h2M15 8h2M15 9.5h2M15 11h2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" fill="none"/></symbol>
<symbol id="i-needle" viewBox="0 0 24 24"><circle cx="6.5" cy="17.5" r="3" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="17.5" r="3" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8.2 15.2L16.5 3.5M15.8 15.2L7.5 3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></symbol>
<symbol id="i-chair" viewBox="0 0 24 24"><path d="M6 3v18M6 13h12v8M6 7h7M6 10h7M6 16.5h12M6 19.5h12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/></symbol>
<symbol id="i-mic" viewBox="0 0 24 24"><path d="M12 2a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V5a3 3 0 0 1 3-3zm-7 9h2a5 5 0 0 0 10 0h2a7 7 0 0 1-6 6.9V21h-2v-3.1A7 7 0 0 1 5 11z"/></symbol>
<symbol id="i-bolt" viewBox="0 0 24 24"><path d="M13 2L4 14h6l-1 8 9-12h-6z"/></symbol>
<symbol id="i-lotus" viewBox="0 0 24 24"><path d="M12 4c1.8 2 2.7 4.2 2.7 6.4A6.6 6.6 0 0 1 12 15a6.6 6.6 0 0 1-2.7-4.6C9.3 8.2 10.2 6 12 4zM4 9c2.6.4 4.6 1.5 6 3.2A7 7 0 0 1 11.5 17 7.6 7.6 0 0 1 6 14.6C4.8 13 4.1 11.1 4 9zm16 0c-.1 2.1-.8 4-2 5.6a7.6 7.6 0 0 1-5.5 2.4 7 7 0 0 1 1.5-4.8c1.4-1.7 3.4-2.8 6-3.2zM2 16c3.4 1 6.7 1.5 10 1.5S18.6 17 22 16c-1.6 3.2-5.4 5-10 5s-8.4-1.8-10-5z"/></symbol>
<symbol id="i-cert" viewBox="0 0 24 24"><path d="M12 2l2.4 2.1 3.1-.5 1 3 3 1-.5 3.1L23 13l-2.1 2.4.5 3.1-3 1-1 3-3.1-.5L12 24l-2.4-2.1-3.1.5-1-3-3-1 .5-3.1L1 13l2.1-2.4-.5-3.1 3-1 1-3 3.1.5zm-1.2 13.6l5.7-5.7-1.4-1.4-4.3 4.3-1.9-1.9-1.4 1.4z"/></symbol>
<symbol id="i-play" viewBox="0 0 24 24"><path d="M7 4l13 8-13 8z"/></symbol>
<symbol id="i-pause" viewBox="0 0 24 24"><path d="M6 4h4v16H6zm8 0h4v16h-4z"/></symbol>
<symbol id="i-prev" viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7z"/></symbol>
<symbol id="i-next" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7z"/></symbol>
<symbol id="i-arrow" viewBox="0 0 24 24"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><path d="M6 5l6 6 6-6 1.4 1.4-6 6 6 6L18 19.8l-6-6-6 6L4.6 18.4l6-6-6-6z"/></symbol>
<symbol id="i-up" viewBox="0 0 24 24"><path d="M12 5l7 7-1.4 1.4L13 8.8V20h-2V8.8l-4.6 4.6L5 12z"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M9.5 16.2L5.3 12l-1.4 1.4 5.6 5.6 12-12L20.1 5.6z"/></symbol>
<symbol id="i-info" viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 15h-2v-6h2zm0-8h-2V7h2z"/></symbol>
<symbol id="i-share" viewBox="0 0 24 24"><path d="M18 16a3 3 0 0 0-2.4 1.2l-7-4.1a3 3 0 0 0 0-2.2l7-4.1A3 3 0 1 0 15 5a3 3 0 0 0 .1.7l-7 4.1a3 3 0 1 0 0 4.4l7 4.1a3 3 0 1 0 2.9-2.3z"/></symbol>
<symbol id="i-link" viewBox="0 0 24 24"><path d="M10.6 13.4a1 1 0 0 1 0-1.4l2.8-2.8a1 1 0 0 1 1.4 1.4l-2.8 2.8a1 1 0 0 1-1.4 0zM8 17H6a4 4 0 0 1 0-8h2v2H6a2 2 0 0 0 0 4h2zm8 0v-2h2a2 2 0 0 0 0-4h-2V9h2a4 4 0 0 1 0 8z"/></symbol>
<symbol id="i-grad" viewBox="0 0 24 24"><path d="M12 3l11 5-11 5L1 8zm-7 8.2l7 3.2 7-3.2V15c0 1.7-3.1 3-7 3s-7-1.3-7-3zm16-.7V15h2v-4.5z"/></symbol>
<symbol id="i-cam" viewBox="0 0 24 24"><path d="M9 3h6l1.5 2H21a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h4.5zm3 5a5 5 0 1 0 5 5 5 5 0 0 0-5-5zm0 2a3 3 0 1 1-3 3 3 3 0 0 1 3-3z"/></symbol>
<symbol id="i-folder" viewBox="0 0 24 24"><path d="M3 5a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></symbol>
<symbol id="i-youtube" viewBox="0 0 24 24"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8zM9.5 15.5v-7l6.3 3.5-6.3 3.5z"/></symbol>
<symbol id="i-instagram" viewBox="0 0 24 24"><path d="M8 3h8a5 5 0 0 1 5 5v8a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5V8a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v8a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3V8a3 3 0 0 0-3-3zm4 3.5A3.5 3.5 0 1 1 8.5 12 3.5 3.5 0 0 1 12 8.5zm0 2A1.5 1.5 0 1 0 13.5 12 1.5 1.5 0 0 0 12 10.5zM17.3 6a1.2 1.2 0 1 1-1.2 1.2A1.2 1.2 0 0 1 17.3 6z"/></symbol>
<symbol id="i-facebook" viewBox="0 0 24 24"><path d="M13.5 21v-7h2.4l.4-2.8h-2.8V9.4c0-.8.2-1.4 1.4-1.4h1.5V5.5c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8v2H8v2.8h2.5V21h3z"/></symbol>
<symbol id="i-twitter" viewBox="0 0 24 24"><path d="M17.5 3h3l-7.1 8.1L21.7 21h-6.1l-4.8-6.3L5.3 21h-3l7.6-8.7L2.5 3h6.2l4.3 5.7L17.5 3zm-1.1 16.2h1.7L7.8 4.7H6L16.4 19.2z"/></symbol>
<symbol id="i-telegram" viewBox="0 0 24 24"><path d="M21.9 4.6l-3.1 14.6c-.2 1-.8 1.3-1.7.8l-4.7-3.5-2.3 2.2c-.3.3-.5.5-.9.5l.3-4.8L18.2 6c.4-.3-.1-.5-.6-.2L6.9 12.5l-4.6-1.4c-1-.3-1-1 .2-1.5l18-6.9c.8-.3 1.6.2 1.4 1.9z"/></symbol>
<symbol id="i-linkedin" viewBox="0 0 24 24"><path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.7-2 4 0 4.7 2.6 4.7 6V21h-4v-5.5c0-1.3 0-3-1.9-3s-2.2 1.4-2.2 2.9V21H9z"/></symbol>
<symbol id="i-whatsapp" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20zm4.4-5.6c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.2-.6.8-.7.9-.1.1-.3.2-.5 0-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.4c.1-.1.2-.2.2-.4.1-.1 0-.3 0-.4l-.7-1.7c-.2-.4-.4-.4-.5-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 1.9s.8 2.2 1 2.4c.1.2 1.6 2.5 4 3.5.6.2 1 .4 1.4.5.6.2 1.1.2 1.5.1.5-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1-.1-.1-.2-.2-.4-.3z"/></symbol>
</defs>
</svg>

<div class="utility">
  <button type="button" class="srlink" data-act="sr">Screen Reader Access</button>
  <span class="spacer"></span>
  <?php echo aamet_render_lang_switcher(); ?>
  <span class="searchwrap">
    <svg class="ic" aria-hidden="true"><use href="#i-search"/></svg>
    <input id="searchIn" type="search" placeholder="Search the site…" aria-label="Search the site" autocomplete="off">
    <div class="sres" id="searchRes" role="listbox"></div>
  </span>
</div>

<?php
$aamet_home_url = function_exists('pll_home_url') ? pll_home_url(aamet_current_lang()) : home_url('/');
$aamet_brand_aria = 'Home — ' . ($aamet_id['name_en'] ?: 'Arutguru Acchuthadasar Musical & Educational Trust');
?>
<header class="brand">
  <a class="brand-a" href="<?php echo esc_url($aamet_home_url); ?>" aria-label="<?php echo esc_attr($aamet_brand_aria); ?>">
    <span class="regwrap">
      <span class="sealwrap">
        <img src="<?php echo esc_url($aamet_id['logo_ta']); ?>" alt="Arutguru Acchuthadasar Trust logo (Tamil)" width="68" height="68" decoding="async" onerror="this.remove()">
      </span>
      <span class="reg ta" lang="ta"><?php echo aamet_format_reg_html($aamet_id['reg_ta']); ?></span>
    </span>
    <span class="names">
      <span class="mottos">
        <span class="motto-side ta" lang="ta"><?php echo esc_html($aamet_id['prayer_left']); ?></span>
        <span class="motto-center ta" lang="ta"><i>உ</i><b class="bl"><?php echo esc_html($aamet_id['prayer_center']); ?></b></span>
        <span class="motto-side ta" lang="ta"><?php echo esc_html($aamet_id['prayer_right']); ?></span>
      </span>
      <span class="tn">
        <span class="tn-ta ta" lang="ta"><?php echo esc_html($aamet_id['name_ta']); ?></span>
        <span class="tn-hi hi" lang="hi"><?php echo esc_html($aamet_id['name_hi']); ?></span>
      </span>
      <h1><?php echo esc_html($aamet_id['name_en']); ?></h1>
    </span>
    <span class="regwrap">
      <span class="sealwrap">
        <img src="<?php echo esc_url($aamet_id['logo_en']); ?>" alt="Arutguru Acchuthadasar Trust logo (English)" width="68" height="68" decoding="async" onerror="this.remove()">
      </span>
      <span class="reg"><?php echo aamet_format_reg_html($aamet_id['reg_en']); ?></span>
    </span>
  </a>
</header>

<nav aria-label="Main">
  <div class="navin">
    <button type="button" id="menuBtn" data-act="menu" aria-expanded="false" aria-controls="navLinks" aria-label="Open menu"><svg class="ic" aria-hidden="true"><use href="#i-menu"/></svg></button>
    <ul id="navLinks"><?php
      wp_nav_menu([
          'theme_location' => 'primary',
          'container'      => false,
          'items_wrap'     => '%3$s',
          'fallback_cb'    => 'aamet_nav_fallback',
      ]);
    ?></ul>
  </div>
</nav>

<div class="rail" id="railFixed" role="navigation" aria-label="Trust social media"></div>

<noscript><div style="padding:1.2rem;text-align:center;font-weight:700">This site needs JavaScript enabled for interactive controls, or call <?php echo esc_html($aamet_ct['phone1']); ?>.</div></noscript>
