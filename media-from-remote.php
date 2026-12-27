<?php

$remoteProtocol = 'https';
$remoteDomain   = 'domain.ext'; // full domain including www if applicable. E.g., www.domain.ext (no protocol)

add_filter('wp_get_attachment_url', function ($url) use ($remoteProtocol, $remoteDomain) {
    return maybe_use_remote_url($url, $remoteProtocol, $remoteDomain);
});

add_filter('wp_get_attachment_image_src', function ($image) use ($remoteProtocol, $remoteDomain) {
    if (is_array($image) && ! empty($image[0])) {
        $image[0] = maybe_use_remote_url($image[0], $remoteProtocol, $remoteDomain);
    }

    return $image;
});

add_filter('wp_calculate_image_srcset', function ($sources) use ($remoteProtocol, $remoteDomain) {
    foreach ($sources as &$source) {
        $source['url'] = maybe_use_remote_url($source['url'], $remoteProtocol, $remoteDomain);
    }

    return $sources;
});

/**
 * Images written into post content keep the URL they were inserted with, so rewrite their src and srcset as well.
 */
add_filter('wp_content_img_tag', function ($image) use ($remoteProtocol, $remoteDomain) {
    return preg_replace_callback('/(\s(src|srcset)\s*=\s*)(["\'])(.*?)\3/is', function (array $match) use ($remoteProtocol, $remoteDomain): string {
        if (strtolower($match[2]) === 'src') {
            return $match[1].$match[3].maybe_use_remote_url(trim($match[4]), $remoteProtocol, $remoteDomain).$match[3];
        }

        // Several URLs separated by commas that each may have a size behind them: "a.jpg 300w, b.jpg 600w".
        $urls = preg_replace_callback('/([^\s,]\S*[^\s,])(\s+[^,]*)?/', function (array $candidate) use ($remoteProtocol, $remoteDomain): string {
            return maybe_use_remote_url($candidate[1], $remoteProtocol, $remoteDomain).($candidate[2] ?? '');
        }, $match[4]);

        return $match[1].$match[3].$urls.$match[3];
    }, $image);
});

/**
 * Replace this site's domain with the remote one when the file is missing here.
 *
 * Copies of the production database (local, acceptance) then show production's uploads without copying them, while
 * files uploaded on the copy itself keep their own URL. URLs on any other host, such as the remote itself or an image
 * embedded from another site, stay as they are.
 *
 * The URL path is resolved against the current site's uploads directory, not ABSPATH: in Bedrock ABSPATH is web/wp/,
 * while uploads live in web/app/uploads (web/app/uploads/sites/{id} on subsites).
 *
 * @param string $url
 * @param string $protocol
 * @param string $remoteDomain
 * @return string
 */
function maybe_use_remote_url(string $url, string $protocol, string $remoteDomain): string
{
    $parsedUrl = parse_url($url);

    if (empty($parsedUrl['path'])) {
        return $url; // Unexpected URL structure.
    }

    $uploads = wp_get_upload_dir();

    if (isset($parsedUrl['host']) && strcasecmp($parsedUrl['host'], (string) parse_url($uploads['baseurl'], PHP_URL_HOST)) !== 0) {
        return $url; // Not on this site: already remote, or someone else's image.
    }

    $uploadsPath = rtrim((string) parse_url($uploads['baseurl'], PHP_URL_PATH), '/');

    if (! str_starts_with($parsedUrl['path'], $uploadsPath . '/')) {
        return $url; // Not in this site's uploads; nothing to compare against.
    }

    $localPath = $uploads['basedir'] . rawurldecode(substr($parsedUrl['path'], strlen($uploadsPath)));

    if (file_exists($localPath)) {
        return $url; // File exists locally.
    }

    $suffix = substr($url, strcspn($url, '?#')); // Query string and fragment, exactly as they were.

    return sprintf('%s://%s%s%s', $protocol, $remoteDomain, $parsedUrl['path'], $suffix);
}
