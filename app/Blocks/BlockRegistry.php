<?php

namespace App\Blocks;

use App\Models\Media;
use App\Support\HtmlSanitizer;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Every block type the site knows: its label, field schema and (for blocks
 * that show table data) a resolver. One place feeds three consumers:
 *
 *  - the public site (`hydrate()` turns stored blocks into page props),
 *  - server-side validation of what the editor saves (`rules()` / `validate()`),
 *  - the visual editor's side panel (`schemas()`, shared as JSON).
 *
 * The Vue component for each type is registered in resources/js/blocks/registry.ts;
 * BlockRegistryTest fails if a type is missing there.
 */
class BlockRegistry
{
    public const MAX_BLOCKS = 60;

    /** A 24x24 stroke star, used when a new row needs an icon. */
    public const DEFAULT_ICON = 'M12 3l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.8 6.2 20.9l1.1-6.5L2.6 9.8l6.5-.9z';

    public const ART = ['team', 'chart', 'idea', 'dashboard', 'shield', 'phone'];

    /** @var array<string, array{label: string, fields: array<int, array<string, mixed>>, items?: Closure}>|null */
    private ?array $definitions = null;

    /** @return array<string, array{label: string, fields: array<int, array<string, mixed>>, items?: Closure}> */
    public function all(): array
    {
        return $this->definitions ??= $this->define();
    }

    /** @return array<int, string> */
    public function types(): array
    {
        return array_keys($this->all());
    }

    public function has(string $type): bool
    {
        return isset($this->all()[$type]);
    }

    /**
     * What the editor's side panel needs per block type: label, fields (list and string_list fields
     * carry a `default` for a new row) and the starting content of a new block of that type.
     *
     * @return array<string, array{label: string, fields: array<int, array<string, mixed>>, defaults: array<string, mixed>}>
     */
    public function schemas(): array
    {
        return array_map(fn (array $d) => [
            'label' => $d['label'],
            'fields' => $this->withDefaults($d['fields']),
            'defaults' => $this->defaultData($d['fields']),
        ], $this->all());
    }

    /**
     * A new block of `$type` with starting content that passes validation, so adding a section
     * never produces a draft the server would reject.
     *
     * @return array<string, mixed>
     */
    public function newBlock(string $type, ?string $id = null): array
    {
        return [
            'id' => $id ?? $type.'-'.Str::lower(Str::random(8)),
            'type' => $type,
            'visible' => true,
            'options' => ['background' => null, 'spacing' => null, 'floating' => true],
            'data' => $this->defaultData($this->fields($type)),
        ];
    }

    /**
     * Rows that are shown from tables (products, clients...) per block type, as the public page would
     * get them. The editor canvas uses them for blocks it draws from unsaved data.
     *
     * @return array<string, mixed>
     */
    public function itemsByType(BlockContext $context = new BlockContext): array
    {
        $out = [];

        foreach ($this->all() as $type => $definition) {
            if (isset($definition['items'])) {
                $out[$type] = $definition['items']($context, []);
            }
        }

        return $out;
    }

    /**
     * The media rows referenced by the stored blocks, keyed by id, so the editor can show images
     * for ids it only holds as numbers.
     *
     * @param  array<int, array<string, mixed>>|null  $blocks
     * @return array<int, array{id: int, url: string, alt: string}>
     */
    public function mediaFor(?array $blocks): array
    {
        $ids = [];

        foreach ($blocks ?? [] as $block) {
            if (is_string($block['type'] ?? null) && $this->has($block['type'])) {
                $this->collectMediaIds($this->fields($block['type']), $block['data'] ?? [], $ids);
            }
        }

        return Media::whereIn('id', array_unique($ids))->get()
            ->mapWithKeys(fn (Media $m) => [$m->id => ['id' => $m->id, 'url' => $m->url(), 'alt' => (string) $m->alt]])
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<int, mixed>  $ids
     */
    private function collectMediaIds(array $fields, mixed $data, array &$ids): void
    {
        if (! is_array($data)) {
            return;
        }

        foreach ($fields as $field) {
            $value = $data[$field['key']] ?? null;

            match ($field['type']) {
                'image' => is_numeric($value) ? $ids[] = (int) $value : null,
                'group' => $this->collectMediaIds($field['fields'], $value, $ids),
                'list' => is_array($value) ? array_walk($value, fn ($row) => $this->collectMediaIds($field['fields'], $row, $ids)) : null,
                default => null,
            };
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    private function withDefaults(array $fields): array
    {
        return array_map(function (array $field) {
            if (isset($field['fields'])) {
                $field['fields'] = $this->withDefaults($field['fields']);
            }

            if ($field['type'] === 'list') {
                $field['default'] = $this->defaultData($field['fields']);
            }

            if ($field['type'] === 'string_list') {
                $field['default'] = __('editor.default_text');
            }

            return $field;
        }, $fields);
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private function defaultData(array $fields): array
    {
        $out = [];

        foreach ($fields as $field) {
            $out[$field['key']] = match ($field['type']) {
                'text', 'textarea' => ($field['required'] ?? true) ? __('editor.default_text') : null,
                'html' => ($field['required'] ?? true) ? '<p>'.__('editor.default_text').'</p>' : null,
                'boolean' => false,
                'select' => ($field['required'] ?? true) ? $field['options'][0] : null,
                'image' => null,
                'link' => ($field['required'] ?? true) ? ['label' => __('editor.default_link'), 'href' => '/'] : null,
                'icon' => self::DEFAULT_ICON,
                'string_list' => array_fill(0, (int) $field['min'], __('editor.default_text')),
                'list' => array_fill(0, (int) $field['min'], $this->defaultData($field['fields'])),
                'group' => $this->defaultData($field['fields']),
            };
        }

        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public function fields(string $type): array
    {
        return ($this->all()[$type] ?? throw new InvalidArgumentException("Unknown block type [$type]."))['fields'];
    }

    /**
     * Validation rules for one block, keyed from `$prefix` (e.g. `blocks.2`).
     *
     * @return array<string, mixed>
     */
    public function rules(string $type, string $prefix): array
    {
        return [
            "$prefix.id" => ['required', 'string', 'max:64'],
            "$prefix.type" => ['required', Rule::in([$type])],
            "$prefix.visible" => ['required', 'boolean'],
            "$prefix.options" => ['required', 'array'],
            "$prefix.options.background" => ['nullable', 'string', 'max:30'],
            "$prefix.options.spacing" => ['nullable', Rule::in(['none', 'sm', 'md', 'lg'])],
            "$prefix.options.floating" => ['boolean'],
            // PRD section 10 markers: content that must be replaced before launch.
            "$prefix.placeholder" => ['nullable', 'boolean'],
            "$prefix.source" => ['nullable', 'string', 'max:40'],
            "$prefix.data" => ['present', 'array'],
            ...$this->fieldRules($this->fields($type), "$prefix.data"),
        ];
    }

    /**
     * Validate a list of stored blocks (unknown types fail). Returns it unchanged when valid.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public function validate(array $blocks, string $attribute = 'blocks'): array
    {
        $rules = [
            $attribute => ['present', 'array', 'max:'.self::MAX_BLOCKS, function (string $name, mixed $value, Closure $fail) {
                // Not `distinct`: mixed with the explicit per-block rules below, Laravel skips it.
                $ids = array_filter(array_column(array_filter($value, 'is_array'), 'id'), 'is_string');

                if (count($ids) !== count(array_unique($ids))) {
                    $fail(__('editor.duplicate_ids'));
                }
            }],
        ];

        foreach ($blocks as $i => $block) {
            $type = $block['type'] ?? null;

            if (! is_string($type) || ! $this->has($type)) {
                $rules["$attribute.$i.type"] = ['required', Rule::in($this->types())];

                continue;
            }

            $rules += $this->rules($type, "$attribute.$i");
        }

        Validator::make([$attribute => $blocks], $rules)->validate();

        return $blocks;
    }

    /**
     * Clean what the editor sent before it is validated and stored: keep only the keys the
     * schema knows, strip tags from plain text fields and allowlist-sanitise `html` fields.
     * Values of the wrong type are left alone so validation can reject them.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return array<int|string, mixed>
     */
    public function sanitize(array $blocks): array
    {
        $out = [];

        foreach ($blocks as $i => $block) {
            $type = is_array($block) ? ($block['type'] ?? null) : null;

            if (! is_string($type) || ! $this->has($type)) {
                $out[$i] = $block;

                continue;
            }

            $options = $block['options'] ?? null;

            if (is_array($options)) {
                $options = array_intersect_key($options, array_flip(['background', 'spacing', 'floating']));

                if (is_string($options['background'] ?? null)) {
                    $options['background'] = $this->plain($options['background']);
                }
            }

            $data = $block['data'] ?? null;

            $out[$i] = [
                'id' => is_string($block['id'] ?? null) ? $this->plain($block['id']) : ($block['id'] ?? null),
                'type' => $type,
                'visible' => $block['visible'] ?? null,
                'options' => $options,
                'data' => is_array($data) ? $this->sanitizeFields($this->fields($type), $data) : $data,
            ]
                + (array_key_exists('placeholder', $block) ? ['placeholder' => $block['placeholder']] : [])
                + (array_key_exists('source', $block) ? ['source' => is_string($block['source']) ? $this->plain($block['source']) : $block['source']] : []);
        }

        return array_is_list($blocks) ? array_values($out) : $out;
    }

    /**
     * Stored blocks become page props: hidden blocks are dropped, media ids become
     * {url, alt}, and list blocks get their rows in `items`.
     *
     * @param  array<int, array<string, mixed>>|null  $blocks
     * @return array<int, array<string, mixed>>
     */
    public function hydrate(?array $blocks, BlockContext $context = new BlockContext): array
    {
        $out = [];

        foreach ($blocks ?? [] as $block) {
            $type = $block['type'] ?? null;

            if (! ($block['visible'] ?? true) || ! is_string($type) || ! $this->has($type)) {
                continue;
            }

            $definition = $this->all()[$type];

            $out[] = [
                'id' => $block['id'],
                'type' => $type,
                'options' => ($block['options'] ?? []) + ['background' => null, 'spacing' => null, 'floating' => true],
                'data' => $this->resolveImages($definition['fields'], $block['data'] ?? [], $context),
                'items' => isset($definition['items']) ? $definition['items']($context, $block['data'] ?? []) : null,
            ];
        }

        return $out;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private function fieldRules(array $fields, string $prefix): array
    {
        $rules = [];

        foreach ($fields as $field) {
            $path = "$prefix.{$field['key']}";
            $presence = ($field['required'] ?? false) ? 'required' : 'nullable';

            switch ($field['type']) {
                case 'text':
                case 'textarea':
                case 'html':
                    $rules[$path] = [$presence, 'string', 'max:'.$field['max']];
                    break;
                case 'icon':
                    $rules[$path] = ['required', 'string', 'max:'.$field['max'], 'regex:/^[A-Za-z0-9\s.,\-]+$/'];
                    break;
                case 'boolean':
                    $rules[$path] = ['boolean'];
                    break;
                case 'select':
                    $rules[$path] = [$presence, Rule::in($field['options'])];
                    break;
                case 'image':
                    $rules[$path] = ['nullable', 'integer', 'exists:media,id'];
                    break;
                case 'link':
                    $rules[$path] = [$presence, 'array'];
                    $rules["$path.label"] = ['required_with:'.$path, 'string', 'max:120'];
                    $rules["$path.href"] = ['required_with:'.$path, 'string', 'max:500', 'regex:/^(\/(?!\/)|#|https?:\/\/|mailto:|tel:)/i'];
                    break;
                case 'string_list':
                    $rules[$path] = [$presence, 'array', 'min:'.$field['min'], 'max:'.$field['max']];
                    $rules["$path.*"] = ['required', 'string', 'max:'.$field['item_max']];
                    break;
                case 'list':
                    $rules[$path] = [$presence, 'array', 'min:'.$field['min'], 'max:'.$field['max']];
                    $rules += $this->fieldRules($field['fields'], "$path.*");
                    break;
                case 'group':
                    $rules[$path] = ['required', 'array'];
                    $rules += $this->fieldRules($field['fields'], $path);
                    break;
            }
        }

        return $rules;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeFields(array $fields, array $data): array
    {
        $out = [];

        foreach ($fields as $field) {
            $key = $field['key'];

            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            $out[$key] = match ($field['type']) {
                'text', 'textarea' => is_string($value) ? $this->plain($value) : $value,
                'html' => is_string($value) ? HtmlSanitizer::clean($value) : $value,
                'link' => is_array($value)
                    ? array_map(fn ($v) => is_string($v) ? $this->plain($v) : $v, array_intersect_key($value, array_flip(['label', 'href'])))
                    : $value,
                'string_list' => is_array($value)
                    ? array_values(array_map(fn ($v) => is_string($v) ? $this->plain($v) : $v, $value))
                    : $value,
                'list' => is_array($value)
                    ? array_values(array_map(fn ($row) => is_array($row) ? $this->sanitizeFields($field['fields'], $row) : $row, $value))
                    : $value,
                'group' => is_array($value) ? $this->sanitizeFields($field['fields'], $value) : $value,
                default => $value,
            };
        }

        return $out;
    }

    /** Plain text: no tags, no control characters (line breaks and tabs stay). */
    private function plain(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', strip_tags($value)) ?? '';
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveImages(array $fields, array $data, BlockContext $context): array
    {
        foreach ($fields as $field) {
            $key = $field['key'];

            if (! array_key_exists($key, $data)) {
                continue;
            }

            $data[$key] = match ($field['type']) {
                'image' => $context->mediaById($data[$key]),
                'group' => is_array($data[$key]) ? $this->resolveImages($field['fields'], $data[$key], $context) : $data[$key],
                'list' => is_array($data[$key])
                    ? array_map(fn ($row) => is_array($row) ? $this->resolveImages($field['fields'], $row, $context) : $row, $data[$key])
                    : $data[$key],
                default => $data[$key],
            };
        }

        return $data;
    }

    /** @return array<string, array{label: string, fields: array<int, array<string, mixed>>, items?: Closure}> */
    private function define(): array
    {
        $art = fn (bool $required = true) => Field::select('art', 'الرسم', self::ART, $required);

        return [
            'hero' => [
                'label' => 'الواجهة',
                'fields' => [
                    Field::stringList('title_lines', 'العنوان (سطر لكل عنصر)', 1, 3, 120),
                    Field::text('tagline', 'العبارة تحت العنوان'),
                ],
            ],
            'products_strip' => [
                'label' => 'شريط المنتجات',
                'fields' => [Field::text('label', 'وصف الشريط (لقارئ الشاشة)', max: 80)],
                'items' => fn (BlockContext $c) => $c->products()->all(),
            ],
            'stats' => [
                'label' => 'ماذا نقدم: الأرقام ومجرة الكلمات',
                'fields' => [
                    Field::text('tag', 'الوسم', max: 60),
                    Field::text('lead', 'النص التمهيدي'),
                    Field::group('clients', 'العملاء', [
                        Field::text('value', 'الرقم', max: 20),
                        Field::text('label', 'التسمية', max: 60),
                        Field::image('image', 'صورة الخلفية'),
                    ]),
                    Field::group('projects', 'المشاريع', [
                        Field::text('value', 'الرقم', max: 20),
                        Field::text('label', 'التسمية', max: 60),
                    ]),
                    Field::stringList('words', 'كلمات المجرة', 1, 30, 60),
                    Field::group('products', 'المنتجات', [
                        Field::text('value', 'الرقم', max: 20),
                        Field::text('label', 'التسمية', max: 60),
                    ]),
                    Field::text('hint', 'ملاحظة الأرقام التوضيحية', false),
                    Field::boolean('show_hint', 'إظهار الملاحظة'),
                ],
            ],
            'advantages' => [
                'label' => 'بماذا نتميز',
                'fields' => [
                    Field::text('tag', 'الوسم', max: 60),
                    Field::text('heading', 'العنوان'),
                    Field::text('text', 'النص', max: 400),
                    Field::list('cards', 'البطاقتان الكبيرتان', [
                        Field::text('title', 'العنوان'),
                        Field::text('text', 'النص', max: 400),
                        $art(),
                        Field::image('image', 'صورة'),
                    ], 1, 4),
                    Field::list('highlights', 'البطاقتان الصغيرتان', [
                        Field::text('title', 'العنوان'),
                        Field::text('text', 'النص', max: 400),
                        $art(false),
                    ], 0, 4),
                ],
            ],
            'featured_products' => [
                'label' => 'أبرز المنتجات (بطاقات تدور)',
                'fields' => [
                    Field::text('heading', 'العنوان'),
                    Field::link('all_link', 'رابط كل المنتجات'),
                    Field::text('more_label', 'نص رابط المنتج', max: 60),
                    Field::text('prev_label', 'تسمية زر السابق', max: 40),
                    Field::text('next_label', 'تسمية زر التالي', max: 40),
                ],
                'items' => fn (BlockContext $c) => $c->products()->all(),
            ],
            'values' => [
                'label' => 'قيمنا',
                'fields' => [
                    Field::text('heading', 'العنوان'),
                    Field::text('text', 'النص', max: 400),
                    Field::list('items', 'القيم', [
                        Field::icon('icon', 'الأيقونة'),
                        Field::text('title', 'العنوان', max: 80),
                        Field::text('text', 'النص', max: 400),
                    ], 1, 8),
                ],
            ],
            'clients' => [
                'label' => 'عملاء وثقوا بنا',
                'fields' => [
                    Field::text('heading', 'العنوان'),
                    Field::link('more_link', 'رابط أسفل الشعارات', false),
                ],
                'items' => fn (BlockContext $c) => $c->clients()->all(),
            ],
            'page_header' => [
                'label' => 'ترويسة الصفحة',
                'fields' => [
                    Field::text('title', 'العنوان'),
                    Field::text('text', 'النص', false, 400),
                ],
            ],
            'products_list' => [
                'label' => 'قائمة المنتجات',
                'fields' => [Field::text('more_label', 'نص رابط المنتج', max: 60)],
                'items' => fn (BlockContext $c) => $c->products()->all(),
            ],
            'services_list' => [
                'label' => 'قائمة الخدمات',
                'fields' => [
                    Field::text('tag', 'الوسم', max: 60),
                    Field::text('cta_label', 'نص الزر', max: 60),
                ],
                'items' => fn (BlockContext $c) => $c->services()->all(),
            ],
            'works_grid' => [
                'label' => 'شبكة الأعمال',
                'fields' => [],
                'items' => fn (BlockContext $c) => $c->works()->all(),
            ],
            'about' => [
                'label' => 'من نحن',
                'fields' => [
                    Field::text('tag', 'الوسم', max: 60),
                    Field::stringList('title_lines', 'العنوان (سطر لكل عنصر)', 1, 3, 120),
                    Field::stringList('paragraphs', 'الفقرات', 1, 8, 1000),
                    $art(),
                    Field::image('image', 'صورة'),
                ],
            ],
            'contact_form' => [
                'label' => 'نموذج التواصل',
                'fields' => [
                    Field::text('title', 'العنوان'),
                    Field::text('text', 'النص', max: 400),
                    Field::text('consent_text', 'نص الموافقة', max: 120),
                    Field::link('consent_link', 'رابط الموافقة'),
                    Field::text('submit_label', 'نص زر الإرسال', max: 60),
                    Field::text('success_message', 'رسالة النجاح', max: 300),
                    Field::text('error_message', 'رسالة الخطأ', max: 300),
                    Field::list('fields', 'الحقول', [
                        Field::text('key', 'المفتاح', max: 40),
                        Field::text('label', 'التسمية', max: 80),
                        Field::select('type', 'النوع', ['text', 'tel', 'email', 'select', 'textarea']),
                        Field::boolean('required', 'مطلوب'),
                        Field::boolean('full', 'بعرض كامل'),
                        Field::select('options_from', 'مصدر الخيارات', ['products_and_services'], false),
                        Field::list('options', 'الخيارات', [
                            Field::text('value', 'القيمة', max: 40),
                            Field::text('label', 'التسمية', max: 80),
                        ], 0, 20),
                    ], 1, 12),
                ],
                'items' => fn (BlockContext $c) => ['products_and_services' => $c->productsAndServices()],
            ],
            'legal_text' => [
                'label' => 'نص قانوني',
                'fields' => [
                    Field::text('title', 'العنوان'),
                    Field::text('draft_note', 'ملاحظة المسودة', false, 300),
                    Field::boolean('show_draft_note', 'إظهار الملاحظة'),
                    Field::list('sections', 'الأقسام', [
                        Field::text('heading', 'العنوان', max: 120),
                        Field::textarea('text', 'النص', max: 3000),
                    ], 1, 30),
                ],
            ],
            'product_hero' => [
                'label' => 'ترويسة المنتج',
                'fields' => [
                    Field::text('logo_text', 'نص الشعار', max: 60),
                    Field::text('title', 'العنوان'),
                    Field::text('text', 'النص', max: 600),
                ],
            ],
            'product_reasons' => [
                'label' => 'لماذا المنتج',
                'fields' => [
                    Field::text('tag', 'الوسم', max: 60),
                    Field::text('heading', 'العنوان'),
                    Field::list('items', 'الأسباب', [
                        Field::text('tag', 'الوسم', max: 60),
                        Field::text('title', 'العنوان'),
                        Field::text('text', 'النص', max: 400),
                        $art(),
                        Field::group('cta', 'الزر', [
                            Field::text('label', 'النص', max: 60),
                            Field::text('about', 'المنتج أو الخدمة في النموذج', max: 40),
                        ]),
                    ], 1, 8),
                ],
            ],
            'product_features' => [
                'label' => 'مميزات المنتج',
                'fields' => [
                    Field::text('tag', 'الوسم', max: 60),
                    Field::text('heading', 'العنوان'),
                    Field::list('items', 'المميزات', [
                        Field::icon('icon', 'الأيقونة'),
                        Field::text('title', 'العنوان', max: 80),
                    ], 1, 12),
                ],
            ],
        ];
    }
}
