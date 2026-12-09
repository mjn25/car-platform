<?php

namespace Tests\Feature\Design;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * DS step 5 (the ad wizard, §21) — the stepped Blade pages over the SAME
 * draft machinery: soft per-step saves, the segmented progress, the
 * selection sheets, the live price conversion, the dnd image grid, the
 * success screen. The classic single form and its E tests are untouched.
 * DS-T39..DS-T44.
 */
class WizardDesignTest extends AdImageTestCase
{
    /** DS-T39 — the wizard primitives render the reference geometry. */
    #[Test]
    public function the_wizard_components_render(): void
    {
        $pick = Blade::render('<x-pick-field sheet-id="w-x" :value="$v" :empty="\'—\'"/>', ['v' => 'Peugeot']);
        $this->assertStringContainsString('data-sheet-open="w-x"', $pick);
        $this->assertStringContainsString('min-h-[42px] w-full items-center gap-2.5 rounded-md2 border border-line', $pick);
        $this->assertStringContainsString('text-ink', $pick); // the filled tone

        $empty = Blade::render("<x-pick-field sheet-id=\"w-x\" :empty=\"'—'\"/>");
        $this->assertStringContainsString('text-sub', $empty); // the empty tone
        $this->assertStringNotContainsString('font-semibold', $empty); // no value → no bold

        $tile = Blade::render('<x-brand-tile name="brand_id" :value="1" label="P" :selected="true"/>');
        $this->assertStringContainsString('aspect-square cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border', $tile);
        $this->assertStringContainsString('border-ink bg-soft', $tile);

        $row = Blade::render('<x-option-row name="x" :value="2" label="L" :selected="true"/>');
        $this->assertStringContainsString('min-h-12 cursor-pointer items-center gap-3 rounded-xl px-3.5', $row);
        $this->assertStringContainsString('peer-checked:bg-brand', $row);

        $progress = Blade::render('<x-wizard-progress :steps="$s" :current="2" :ad-id="7"/>', [
            's' => ['vehicle', 'price', 'specs', 'health', 'final'],
        ]);
        $this->assertStringContainsString('bg-green ring-[2.52px] ring-green/20', $progress); // current bullet
        $this->assertStringContainsString('border border-line bg-field', $progress); // upcoming bullet
        $this->assertStringContainsString('/panel/ads/new/7/1', $progress); // past step links back
        $this->assertStringContainsString('size-[14.36px]', $progress);
        $this->assertStringContainsString('width: 25%', $progress); // the connector fill (1 of 4 gaps)

        $toast = Blade::render('<x-toast/>', ['__flash' => []]);
        $this->assertStringContainsString('id="toasts"', $toast);
    }

    /** DS-T40 — DoD #5: the wizard views and components carry NO raw Persian. */
    #[Test]
    public function the_wizard_views_carry_no_persian_outside_lang(): void
    {
        $views = [
            'resources/views/wizard/step1.blade.php',
            'resources/views/wizard/step2.blade.php',
            'resources/views/wizard/step3.blade.php',
            'resources/views/wizard/step4.blade.php',
            'resources/views/wizard/step5.blade.php',
            'resources/views/wizard/done.blade.php',
            'resources/views/components/pick-field.blade.php',
            'resources/views/components/brand-tile.blade.php',
            'resources/views/components/option-row.blade.php',
            'resources/views/components/wizard-progress.blade.php',
            'resources/views/components/toast.blade.php',
        ];
        foreach ($views as $rel) {
            $code = (string) preg_replace('/{{--.*?--}}/s', '', (string) file_get_contents(dirname(__DIR__, 3).'/'.$rel));
            preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $code, $m);
            $this->assertSame([], $m, "raw Persian outside lang: $rel");
        }
    }

    /** DS-T41 — the full walk: steps save softly, publish runs the pipeline. */
    #[Test]
    public function the_wizard_walks_and_publishes(): void
    {
        Storage::fake('public_media');
        $this->actingAs($this->user);

        // start: a draft is created and step 1 renders
        $response = $this->get('/panel/ads/new');
        $response->assertRedirect();
        preg_match('#/panel/ads/new/(\d+)/1#', (string) $response->headers->get('Location'), $m);
        $adId = (int) $m[1];
        $ad = Ad::query()->findOrFail($adId);
        $this->assertSame(Ad::STATUS_DRAFT, (string) $ad->status);

        $step1 = $this->get("/panel/ads/new/{$adId}/1");
        $step1->assertOk();
        $html = $step1->getContent();
        $this->assertStringContainsString('sticky top-0 z-30 flex h-12 items-center', $html); // §21 header
        $this->assertStringContainsString('data-sheet-open="w-brand"', $html);
        $this->assertStringContainsString('data-autosubmit', $html); // brand → its models
        $this->assertStringContainsString('grid grid-cols-4 gap-2', $html); // §20 brand tiles

        // step 1 saves softly and advances
        $this->post("/panel/ads/new/{$adId}/1/save", [
            'brand_id' => $this->brandId, 'model_id' => $this->modelId,
            'year_calendar' => 'jalali', 'year' => 1404, 'condition' => 'used',
            'city_id' => $this->cityId, 'mileage' => 85000,
        ])->assertRedirect("/panel/ads/new/{$adId}/2");

        $row = DB::table('ads')->find($adId);
        $this->assertSame(1404, (int) $row->year);
        $this->assertSame('used', $row->condition);

        // step 2: the price page + the live conversion wiring, then save
        $step2 = $this->get("/panel/ads/new/{$adId}/2");
        $step2->assertOk();
        $this->assertStringContainsString('data-price-input="price"', $step2->getContent());
        $this->assertStringContainsString('data-show-when="sale_type=installment"', $step2->getContent());
        $this->post("/panel/ads/new/{$adId}/2/save", [
            'price_type' => 'fixed', 'price' => 450000000, 'sale_type' => 'cash',
        ])->assertRedirect("/panel/ads/new/{$adId}/3");

        // step 3: fuel cards inline + the color sheet, then save
        $step3 = $this->get("/panel/ads/new/{$adId}/3");
        $step3->assertOk();
        $this->assertStringContainsString('w-[76px]', $step3->getContent()); // §20 FuelCard
        $this->post("/panel/ads/new/{$adId}/3/save", [
            'fuel_type' => 'petrol', 'gearbox' => 'manual',
        ])->assertRedirect("/panel/ads/new/{$adId}/4");

        // step 4: the body health sheet, then save
        $this->get("/panel/ads/new/{$adId}/4")->assertOk();
        $this->post("/panel/ads/new/{$adId}/4/save", [
            'body_condition' => 'unpainted',
        ])->assertRedirect("/panel/ads/new/{$adId}/5");

        // step 5: the description form, the upload buttons and the dnd grid
        $this->upload($ad, [
            UploadedFile::fake()->image('a.jpg', 640, 480),
            UploadedFile::fake()->image('b.png', 640, 480),
        ])->assertRedirect();

        $step5 = $this->get("/panel/ads/new/{$adId}/5");
        $step5->assertOk();
        $html5 = $step5->getContent();
        $this->assertStringContainsString('data-dnd-input="ids_order"', $html5);
        $this->assertStringContainsString('formaction', $html5); // publish rides the form
        $this->assertStringContainsString('capture="environment"', $html5); // the camera button

        // publish: the description soft-saves first, then the full pipeline
        $this->post("/panel/ads/new/{$adId}/publish", [
            'description' => 'خودروی تمیز، بدون رنگ، لاستیک‌ها نو.',
        ])->assertRedirect('/panel/ads/new/done');

        $this->assertSame(Ad::STATUS_PENDING_REVIEW, (string) $ad->fresh()->status);
        $done = $this->get('/panel/ads/new/done');
        $done->assertOk();
        $this->assertStringContainsString('size-24', $done->getContent());
    }

    /** DS-T42 — the save-draft button leaves the wizard to the list. */
    #[Test]
    public function the_save_draft_button_lands_on_the_list(): void
    {
        $this->actingAs($this->user);
        $ad = AdService::createDraft($this->user);

        $this->post("/panel/ads/new/{$ad->id}/4/save?redirect=stay", [
            'body_condition' => 'unpainted',
        ])->assertRedirect('/panel/ads');
    }

    /** DS-T43 — ownership: another user's draft is a 404 (E §13.1). */
    #[Test]
    public function foreign_drafts_are_a_404(): void
    {
        $this->actingAs($this->user);
        $ad = AdService::createDraft($this->user);
        $other = $this->makeUser();
        $this->actingAs($other);

        $this->get("/panel/ads/new/{$ad->id}/1")->assertNotFound();
        $this->post("/panel/ads/new/{$ad->id}/1/save", ['year' => 1400])->assertNotFound();
    }

    /** DS-T44 — the JS modules exist and boot through app.js. */
    #[Test]
    public function the_behavior_modules_are_wired(): void
    {
        foreach (['format.js', 'dnd.js', 'toast.js'] as $file) {
            self::assertFileExists(base_path("resources/js/design/$file"));
        }
        $appJs = (string) file_get_contents(base_path('resources/js/app.js'));
        $this->assertStringContainsString('bootToasts()', $appJs);
        $this->assertStringContainsString('bootPriceInputs()', $appJs);
        $this->assertStringContainsString('bootDnd()', $appJs);
        $this->assertStringContainsString('bootShowWhen()', $appJs);
    }
}
