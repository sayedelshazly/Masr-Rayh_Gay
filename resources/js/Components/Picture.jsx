/**
 * Image with a WebP version when one exists.
 *
 * Local site photos (/images/...jpg) have two WebP copies next to
 * them: a 640px one for cards and a 1280px one for big areas. The
 * browser picks the smallest that fits, and falls back to the
 * original JPG if it cannot read WebP. Photos below the fold are
 * lazy-loaded, so they download only when the visitor scrolls near
 * them. Pass `priority` for the one image at the very top of a page.
 * Any other image (admin uploads, external) is rendered as before.
 */
const LOCAL_PHOTO = /^\/images\/(.+)\.(jpe?g|png)$/i;

export default function Picture({ src, alt = '', sizes = '100vw', priority = false, className, ...rest }) {
    const match = typeof src === 'string' ? src.match(LOCAL_PHOTO) : null;
    const loading = priority ? 'eager' : 'lazy';
    const common = { alt, className, loading, decoding: 'async', ...(priority ? { fetchPriority: 'high' } : {}), ...rest };

    if (!match) {
        return <img src={src} {...common} />;
    }

    const base = `/images/${match[1]}`;

    return (
        <picture className="contents">
            <source type="image/webp" srcSet={`${base}-640.webp 640w, ${base}.webp 1280w`} sizes={sizes} />
            <img src={src} {...common} />
        </picture>
    );
}
