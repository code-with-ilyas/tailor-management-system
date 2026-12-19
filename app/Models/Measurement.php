<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Measurement extends Model
{
    use HasFactory;
    use BelongsToTenant;

    /**
     * Design B measurement-card style groups.
     * group => [label_en, label_ur, options: value => [en, ur]]
     */
    public const STYLES = [
        'collar_style' => [
            'label' => 'Collar', 'label_ur' => 'کالر',
            'options' => [
                'gol' => ['Round', 'گول بین'],
                'choras' => ['Square', 'چورس بین'],
                'ban' => ['Ban', 'بین کالر'],
            ],
        ],
        'cuff_style' => [
            'label' => 'Cuff', 'label_ur' => 'کف',
            'options' => [
                'gol' => ['Round', 'گول کف'],
                'choras' => ['Square', 'چورس کف'],
                'button' => ['Button', 'بٹن کف'],
            ],
        ],
        'pocket_style' => [
            'label' => 'Pocket', 'label_ur' => 'جیب',
            'options' => [
                'side' => ['Side', 'سائیڈ پاکٹ'],
                'chest' => ['Chest', 'پاکٹ'],
                'round' => ['Round', 'گول جیب'],
            ],
        ],
        'daman_style' => [
            'label' => 'Daman', 'label_ur' => 'دامن',
            'options' => [
                'gol' => ['Round', 'گول دامن'],
                'choras' => ['Square', 'چورس دامن'],
            ],
        ],
        'placket_style' => [
            'label' => 'Placket', 'label_ur' => 'پٹی',
            'options' => [
                'buttons' => ['Buttons', 'بٹن پٹی'],
                'hidden' => ['Hidden', 'چھپی پٹی'],
                'design' => ['Design', 'ڈیزائن پٹی'],
            ],
        ],
    ];

    /** Extra-option pills (stored in style_options['extra_options']). key => [en, ur] */
    public const EXTRA_OPTIONS = [
        'double_silai' => ['Double Silai', 'ڈبل سلائی'],
        'embroidery' => ['Embroidery', 'گلدوزی'],
        'cufflink' => ['Cufflink', 'کف لنک'],
        'design_patti' => ['Design Patti', 'ڈیزائن پٹی'],
        'band_gala' => ['Band Gala', 'بند گلے'],
        'shalwar_pocket' => ['Shalwar Pocket', 'شلوار جیب'],
        'check_design' => ['Check Design', 'چیک ڈیزائن'],
        'side_slits' => ['Side Slits (Chaak)', 'چاک'],
    ];

    /** Legacy style_options groups kept for older records / garment data. */
    public const LEGACY_STYLE_GROUPS = [
        'garment' => ['Shirt', 'Trouser', 'Waistcoat', 'Shalwar Kameez', 'Other'],
        'fit' => ['Classic Fit', 'Slim Fit', 'Regular Fit'],
        'color' => ['White', 'Black', 'Navy Blue', 'Sky Blue', 'Maroon', 'Grey', 'Beige', 'Olive', 'Other'],
        'button_style' => ['White', 'Black', 'Pearl Button', 'Metal Button'],
        'fabric_type' => ['Cotton', 'Linen', 'Wash n Wear', 'Oxford'],
    ];

    /** The 8 core card tiles: field => [roman label, urdu, english]. */
    public const CORE_FIELDS = [
        'length' => ['Lambai', 'لمبائی', 'Length'],
        'sleeves' => ['Bazu', 'بازو', 'Sleeve'],
        'shoulders' => ['Teera', 'تیرہ', 'Shoulder'],
        'neck' => ['Gala', 'گلہ', 'Neck'],
        'chest' => ['Chaati', 'چھاتی', 'Chest'],
        'hip' => ['Daman', 'دامن', 'Hem'],
        'shalwar_length' => ['Shalwar Lambai', 'شلوار لمبائی', 'Shalwar'],
        'bottom' => ['Pancha', 'پانچہ', 'Bottom'],
    ];

    /** Remaining numeric fields shown under "More measurements". */
    public const MORE_FIELDS = [
        'waist' => 'Waist',
        'collar' => 'Collar Size',
        'armhole' => 'Armhole',
        'bicep' => 'Bicep',
        'wrist' => 'Wrist',
        'inseam' => 'Inseam',
        'outseam' => 'Outseam',
        'pant_length' => 'Pant Length',
        'thigh' => 'Thigh',
        'knee' => 'Knee',
    ];

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'name',
        'is_default',
        'chest',
        'waist',
        'hip',
        'length',
        'shoulders',
        'sleeves',
        'armhole',
        'neck',
        'collar',
        'bicep',
        'wrist',
        'inseam',
        'outseam',
        'shalwar_length',
        'bottom',
        'pant_length',
        'thigh',
        'knee',
        'collar_style',
        'cuff_style',
        'pocket_style',
        'daman_style',
        'placket_style',
        'notes',
        'fabric_preference',
        'style_options',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'style_options' => 'array',
        'chest' => 'decimal:1',
        'waist' => 'decimal:1',
        'hip' => 'decimal:1',
        'length' => 'decimal:1',
        'shoulders' => 'decimal:1',
        'sleeves' => 'decimal:1',
        'armhole' => 'decimal:1',
        'neck' => 'decimal:1',
        'bicep' => 'decimal:1',
        'wrist' => 'decimal:1',
        'inseam' => 'decimal:1',
        'outseam' => 'decimal:1',
        'thigh' => 'decimal:1',
        'knee' => 'decimal:1',
    ];

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** English label for a selected style value, or null. */
    public function styleLabel(string $group): ?string
    {
        $value = $this->{$group} ?? null;
        if (!$value) {
            return null;
        }

        return self::STYLES[$group]['options'][$value][0] ?? null;
    }

    /** Selected extra-option keys (whitelisted). */
    public function extraOptions(): array
    {
        $opts = (array) (($this->style_options ?? [])['extra_options'] ?? []);

        return array_values(array_intersect($opts, array_keys(self::EXTRA_OPTIONS)));
    }

    /** Selected extra-option English labels. */
    public function extraOptionLabels(): array
    {
        return array_map(fn ($k) => self::EXTRA_OPTIONS[$k][0], $this->extraOptions());
    }

    public function hasCardStyles(): bool
    {
        foreach (array_keys(self::STYLES) as $group) {
            if (!empty($this->{$group})) {
                return true;
            }
        }

        return !empty($this->extraOptions());
    }

    /**
     * One-line style summary carried to orders/invoices,
     * e.g. "Collar: Ban · Cuff: Square · Pocket: Side · Daman: Round · Placket: Buttons · Double Silai, Cufflink".
     */
    public function styleSummary(): string
    {
        $parts = [];
        foreach (self::STYLES as $group => $def) {
            $label = $this->styleLabel($group);
            if ($label) {
                $parts[] = $def['label'] . ': ' . $label;
            }
        }

        $extras = $this->extraOptionLabels();
        if ($extras) {
            $parts[] = implode(', ', $extras);
        }

        return implode(' · ', $parts);
    }

    /**
     * Map card styles onto the order style-builder radio values
     * (orders.partials.style-builder) for Copy-to-Order prefill.
     */
    public function orderStylePrefill(): array
    {
        $prefill = [];

        $collarMap = ['ban' => 'Ban', 'gol' => 'Round', 'choras' => 'Collar'];
        if (isset($collarMap[$this->collar_style ?? ''])) {
            $prefill['collar_style'] = $collarMap[$this->collar_style];
        }

        $pocketMap = ['side' => 'Side Pocket', 'chest' => 'Chest Pocket'];
        if (isset($pocketMap[$this->pocket_style ?? ''])) {
            $prefill['pocket_style'] = $pocketMap[$this->pocket_style];
        }

        if (($this->cuff_style ?? null) === 'button' || ($this->placket_style ?? null) === 'buttons') {
            $prefill['button_border'] = 'Button';
        }

        return $prefill;
    }

    /** Trim trailing .0 for card display (29.5 stays, 24.0 → 24). */
    public function cardValue(string $field): ?string
    {
        $value = $this->{$field};
        if ($value === null || $value === '') {
            return null;
        }

        $formatted = number_format((float) $value, 1, '.', '');

        return str_ends_with($formatted, '.0') ? substr($formatted, 0, -2) : $formatted;
    }

    // Get full measurement as text
    public function getFullMeasurementsAttribute()
    {
        $measurements = [];

        if ($this->chest) $measurements[] = "Chest: {$this->chest}\"";
        if ($this->waist) $measurements[] = "Waist: {$this->waist}\"";
        if ($this->hip) $measurements[] = "Hip: {$this->hip}\"";
        if ($this->length) $measurements[] = "Length: {$this->length}\"";
        if ($this->shoulders) $measurements[] = "Shoulders: {$this->shoulders}\"";
        if ($this->sleeves) $measurements[] = "Sleeves: {$this->sleeves}\"";

        return implode(' | ', $measurements);
    }
}
