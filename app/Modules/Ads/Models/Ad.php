<?php

namespace App\Modules\Ads\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * E §4.1: one advertisement. The status column is NEVER mass-assigned —
 * every transition goes through AdStateMachine::transition() (E-T04, test
 * of architecture). Locked fields (brand/model/trim/year/year_calendar/
 * condition, title/slug) freeze at first_submitted_at (E §8.1).
 *
 * @property int $id
 * @property int $user_id
 * @property string|null $title
 * @property string|null $slug
 * @property string $status
 * @property int $row_version
 * @property string|null $review_mode
 * @property string|null $reject_reason_public
 * @property string|null $reject_reason_internal
 * @property Carbon|null $pending_since
 * @property Carbon|null $first_submitted_at
 * @property Carbon|null $submitted_at
 * @property Carbon|null $first_published_at
 * @property Carbon|null $last_activated_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $ended_at
 * @property Carbon|null $retention_anchor_at
 * @property Carbon|null $bumped_at
 */
final class Ad extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_SOLD = 'sold';

    public const STATUS_DELETED = 'deleted';

    public const STATUS_SUSPENDED = 'suspended';

    /** E §5: the four non-active states that are "list-only" for the owner. */
    public const INACTIVE_STATES = [
        self::STATUS_EXPIRED,
        self::STATUS_SOLD,
        self::STATUS_DELETED,
        self::STATUS_SUSPENDED,
    ];

    public const FUEL_TYPES = ['petrol', 'dual_cng', 'dual_lpg', 'diesel', 'hybrid', 'electric'];

    public const GEARBOXES = ['manual', 'automatic'];

    public const BODY_CONDITIONS = ['unpainted', 'minor_paint', 'partial_paint', 'full_paint', 'accident'];

    public const SALE_TYPES = ['cash', 'installment'];

    public const PRICE_TYPES = ['fixed', 'negotiable', 'call'];

    public const CALENDARS = ['jalali', 'gregorian'];

    public const CONDITIONS = ['used', 'zero'];

    protected $table = 'ads';

    protected $fillable = [
        'brand_id', 'model_id', 'trim_id', 'year', 'year_calendar', 'condition',
        'city_id', 'mileage', 'color_id', 'fuel_type', 'gearbox', 'body_condition',
        'sale_type', 'price_type', 'price', 'down_payment', 'installment_count',
        'installment_amount', 'description', 'contact_phone',
    ];

    protected function casts(): array
    {
        return [
            'pending_since' => 'datetime:6',
            'first_submitted_at' => 'datetime:6',
            'submitted_at' => 'datetime:6',
            'first_published_at' => 'datetime:6',
            'last_activated_at' => 'datetime:6',
            'expires_at' => 'datetime:6',
            'bumped_at' => 'datetime:6',
            'ended_at' => 'datetime:6',
            'retention_anchor_at' => 'datetime:6',
        ];
    }

    /** E §13.3: public scope — ONLY active ads exist for the public (E-T48).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublic($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)->whereNull('deleted_at');
    }

    /** @return HasMany<AdImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(AdImage::class);
    }
}
