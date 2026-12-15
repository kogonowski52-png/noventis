<?php

declare(strict_types=1);

function campaignHtmlUrl(string $value, bool $image = false): ?string
{
    if ($value === '' || strlen($value) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
        return null;
    }
    if (!$image && str_starts_with($value, 'mailto:')) {
        return filter_var(substr($value, 7), FILTER_VALIDATE_EMAIL) ? $value : null;
    }
    $url = parse_url($value);
    if (!$url || strtolower($url['scheme'] ?? '') !== 'https' || empty($url['host'])
        || isset($url['user']) || isset($url['pass']) || !filter_var($value, FILTER_VALIDATE_URL)) {
        return null;
    }
    return $value;
}

function campaignCleanHtmlNode(DOMNode $node): string
{
    if ($node instanceof DOMText) {
        return h($node->nodeValue);
    }
    if (!$node instanceof DOMElement) {
        return '';
    }
    $tag = strtolower($node->tagName);
    if (in_array($tag, ['script', 'style', 'svg', 'math', 'iframe', 'object', 'template', 'noscript', 'form', 'head'], true)) {
        return '';
    }
    if ($tag === 'br' || $tag === 'hr') {
        return "<$tag>";
    }
    if ($tag === 'img') {
        $url = campaignHtmlUrl($node->getAttribute('src'), true);
        return $url === null ? '' : '<img src="' . h($url) . '" alt="' . h(mb_substr($node->getAttribute('alt'), 0, 180))
            . '" style="max-width:100%;height:auto;display:block">';
    }
    $text = '';
    foreach ($node->childNodes as $child) {
        $text .= campaignCleanHtmlNode($child);
    }
    if ($tag === 'a') {
        $url = campaignHtmlUrl($node->getAttribute('href'));
        return $url === null ? $text : '<a href="' . h($url) . '" rel="noopener noreferrer">' . $text . '</a>';
    }
    if (in_array($tag, ['p', 'div', 'strong', 'b', 'em', 'i', 'u', 'blockquote', 'h1', 'h2', 'h3', 'ul', 'ol', 'li', 'span'], true)) {
        return "<$tag>$text</$tag>";
    }
    return $text;
}

function campaignCleanHtml(string $input): string
{
    $input = correspondenceText($input, 'Treść HTML', 12000, true);
    if (!class_exists(DOMDocument::class)) {
        throw new DomainException('Edytor kampanii wymaga włączonego rozszerzenia DOM w PHP.');
    }
    $doc = new DOMDocument();
    $doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>' . $input, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $body = $doc->getElementsByTagName('body')->item(0);
    $html = $body ? campaignCleanHtmlNode($body) : '';
    if (trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
        throw new DomainException('Wpisz tekst wiadomości do edytora HTML.');
    }
    return $html;
}

function campaignEmailHtml(array $campaign, bool $preview = false): string
{
    $logo = $campaign['logo'] ? '<p><img width="130" src="' . ($preview ? '/assets/mail-logo.png' : 'cid:noventis-logo')
        . '" alt="NOVENTIS PSA" style="background:#18232a;padding:8px;max-width:100%"></p>' : '';
    $policy = $preview ? '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src \'self\' https:; style-src \'unsafe-inline\'">' : '';
    return '<!doctype html><html lang="pl"><head><meta charset="utf-8">' . $policy . '</head>'
        . '<body style="font:16px/1.5 Arial,sans-serif;color:#18232a;padding:18px"><main style="max-width:600px;margin:auto">'
        . $logo . $campaign['html'] . '<hr><p><strong>NOVENTIS PSA – Biuro</strong><br>' . h(settings()['address'])
        . '<br><a href="mailto:' . h(COMPANY_EMAIL) . '">' . h(COMPANY_EMAIL) . '</a><br>'
        . '<a href="https://noventis24.pl">noventis24.pl</a></p>'
        . '<p>Można wycofać zgodę na informacje handlowe, odpowiadając na tę wiadomość.</p></main></body></html>';
}

function campaignEmailText(array $campaign): string
{
    $html = preg_replace('~</(?:p|li|div|h[1-3]|blockquote)>|<br>~i', "\n", $campaign['html']);
    $html = preg_replace('~<a href="([^"]*)"[^>]*>(.*?)</a>~s', '$2 ($1)', $html);
    return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
        . "\n\nNOVENTIS PSA – Biuro\n" . settings()['address'] . "\n" . COMPANY_EMAIL . "\nhttps://noventis24.pl"
        . "\n\nMożna wycofać zgodę na informacje handlowe, odpowiadając na tę wiadomość.";
}
