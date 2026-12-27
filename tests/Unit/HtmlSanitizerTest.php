<?php

use App\Support\HtmlSanitizer;

it('keeps the allowed formatting', function () {
    expect(HtmlSanitizer::clean('<p>مرحبا <strong>بكم</strong> و<em>أهلا</em></p><ul><li>أ</li></ul>'))
        ->toBe('<p>مرحبا <strong>بكم</strong> و<em>أهلا</em></p><ul><li>أ</li></ul>');
});

it('removes scripts, styles, frames and their content', function (string $dirty) {
    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)->not->toContain('<script')->not->toContain('alert')->not->toContain('display')->not->toContain('<iframe')->not->toContain('<style')->not->toContain('<svg');
})->with([
    '<p>a</p><script>alert(1)</script>',
    '<iframe src="https://evil.test"></iframe><p>a</p>',
    '<style>body{display:none}</style><p>a</p>',
    '<svg onload="alert(1)"><script>alert(1)</script></svg>',
]);

it('removes event handlers, styles and every attribute except a safe link href', function () {
    $clean = HtmlSanitizer::clean('<p onclick="x()" style="color:red" class="a" id="b">hi</p><img src=x onerror=alert(1)><a href="https://ok.test/p" onclick="x()" target="_blank">l</a>');

    expect($clean)->toBe('<p>hi</p><a href="https://ok.test/p" rel="noopener noreferrer">l</a>');
});

it('drops dangerous link targets', function (string $href) {
    expect(HtmlSanitizer::clean('<a href="'.$href.'">x</a>'))->toBe('<a>x</a>');
})->with([
    'javascript:alert(1)',
    'JaVaScRiPt:alert(1)',
    ' javascript:alert(1)',
    "java\tscript:alert(1)",
    'data:text/html;base64,PHNjcmlwdD4=',
    'vbscript:x',
    '//evil.test/x',
]);

it('allows relative, anchor, mailto and tel links', function (string $href) {
    expect(HtmlSanitizer::clean('<a href="'.$href.'">x</a>'))->toContain('href="'.$href.'"');
})->with(['/products', '#top', 'mailto:a@b.test', 'tel:+966500000000', 'http://ok.test']);

it('unwraps unknown tags but keeps their text, and removes comments', function () {
    expect(HtmlSanitizer::clean('<div><span>نص</span><!-- hidden --></div><marquee>m</marquee>'))->toBe('نصm');
});

it('returns an empty string for empty input and is idempotent', function () {
    expect(HtmlSanitizer::clean('   '))->toBe('');

    $once = HtmlSanitizer::clean('<p onclick="x">a <script>b</script><a href="javascript:1">c</a> <b>d</b></p>');

    expect(HtmlSanitizer::clean($once))->toBe($once);
});

/** Payloads from the XSS cheat sheets: encoded schemes, mutation (mXSS) tricks, comments, CDATA, base/meta. */
it('leaves no executable markup after known XSS payloads', function (string $dirty) {
    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)
        ->not->toMatch('/<(script|img|svg|style|iframe|form|button|base|meta|math|noscript)\b/i')
        ->not->toMatch('/\son[a-z]+\s*=/i')
        ->not->toMatch('/(javascript|data|vbscript):/i')
        ->not->toContain('formaction');
})->with([
    'tab inside scheme' => '<a href="jav&#x09;ascript:alert(1)">x</a>',
    'numeric entity scheme' => '<a href="&#106;avascript:alert(1)">x</a>',
    'leading space' => '<a href=" javascript:alert(1)">x</a>',
    'data url' => '<a href="data:text/html,<script>alert(1)</script>">x</a>',
    'mglyph mutation' => '<math><mtext><table><mglyph><style><!--</style><img title="--&gt;&lt;img src=1 onerror=alert(1)&gt;">',
    'noscript mutation' => '<noscript><p title="</noscript><img src=x onerror=alert(1)>">',
    'svg style' => '<svg><style><img src=x onerror=alert(1)></style></svg>',
    'cdata' => '<p>a<![CDATA[<img src=x onerror=alert(1)>]]></p>',
    'formaction' => '<form action="/x"><button formaction="javascript:alert(1)">x</button></form>',
    'img onerror' => '<img src="x" onerror="alert(1)">',
    'mouseover on link' => '<p><a href="https://ok.test" onmouseover="alert(1)">x</a></p>',
    'html comment' => '<!-- <script>alert(1)</script> --><p>x</p>',
    'processing instruction' => '<?php echo 1; ?><p>x</p>',
    'base tag' => '<base href="https://evil.test/"><p>x</p>',
    'meta refresh' => '<meta http-equiv="refresh" content="0;url=https://evil.test"><p>x</p>',
    'null byte' => "<p>\0<script>alert(1)</script></p>",
    'broken tag' => '<<script>script>alert(1)<</script>/script>',
]);

it('keeps escaped text escaped, so a visible "<script>" stays text', function () {
    expect(HtmlSanitizer::clean('<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>'))->toBe('<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>');
});

it('drops protocol-relative links', function () {
    expect(HtmlSanitizer::clean('<a href="//evil.test">x</a>'))->toBe('<a>x</a>');
});
