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
    return preg_replace_callback('/(\s(?:src|srcset)\s*=\s*)(["\'])(.*?)\2/is', function (array $match) use ($remoteProtocol, $remoteDomain): string {
        $urls = preg_replace_callback('/[^\s,"\']+\.(?:jpe?g|png|gif|webp|avif|svg)\b/i', function (array $url) use ($remoteProtocol, $remoteDomain): string {
            return maybe_use_remote_url($url[0], $remoteProtocol, $remoteDomain);
        }, $match[3]);

        return $match[1].$match[2].$urls.$match[2];
    }, $image);
});

/**
 * Replace the local domain with the remote one when the file is missing here and the URL isn't remote already.
 *
 * Copies of the production database (local, acceptance) then show production's uploads without copying them, while
 * files uploaded on the copy itself keep their own URL. The host is compared exactly: staging.domain.ext contains
 * "domain.ext" but isn't the remote.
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

    if (strcasecmp($parsedUrl['host'] ?? '', $remoteDomain) === 0) {
        return $url; // Already remote.
    }

    $uploads = wp_get_upload_dir();
    $uploadsPath = rtrim((string) parse_url($uploads['baseurl'], PHP_URL_PATH), '/');

    if (! str_starts_with($parsedUrl['path'], $uploadsPath . '/')) {
        return $url; // Not in this site's uploads; nothing to compare against.
    }

    $localPath = $uploads['basedir'] . rawurldecode(substr($parsedUrl['path'], strlen($uploadsPath)));

    if (file_exists($localPath)) {
        return $url; // File exists locally.
    }

    $remoteUrl = sprintf('%s://%s%s', $protocol, $remoteDomain, $parsedUrl['path']);

    return $remoteUrl;
}
