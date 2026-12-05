{{--
    E §9 (S5): the pictures of the ad in the owner panel. Included by
    edit.blade.php (draft) and preview.blade.php (every other status).
    $canManageImages comes from AdImageService::editable() — when it is
    false (pending_review, expired, sold, suspended, deleted) not a single
    form is rendered here, and the service refuses the routes anyway.
    Everything is escaped output; the stored names are random and are never
    used for anything but the img src.
--}}
<section class="ad-images">
    <h2>{{ __('ads.images.title') }}</h2>

    @if (is_array(session('image_errors')) && session('image_errors') !== [])
        <ul role="alert">
            @foreach (session('image_errors') as $error)
                <li>{{ $error['name'] }}: {{ $error['message'] }}</li>
            @endforeach
        </ul>
    @endif

    @php
        $ids = array_map(static fn (array $row): int => $row['id'], $images);
        $count = count($ids);
    @endphp

    @if ($images === [])
        <p>{{ __('ads.images.empty') }}</p>
    @else
        <ol>
            @foreach ($images as $index => $image)
                @php
                    // the order the PATCH route receives when THIS picture
                    // moves one place up / down
                    $up = $ids;
                    $down = $ids;
                    if ($index > 0) {
                        [$up[$index - 1], $up[$index]] = [$up[$index], $up[$index - 1]];
                    }
                    if ($index < $count - 1) {
                        [$down[$index], $down[$index + 1]] = [$down[$index + 1], $down[$index]];
                    }
                @endphp
                <li>
                    <img src="{{ $image['url'] }}"
                         alt="{{ __('ads.images.picture_alt', ['n' => $index + 1]) }}"
                         width="{{ $image['width'] }}" height="{{ $image['height'] }}" loading="lazy">
                    @if ($index === 0)
                        <p><strong>{{ __('ads.images.main') }}</strong></p>
                    @endif

                    @if ($canManageImages)
                        @if ($index > 0)
                            <form method="POST" action="{{ route('panel.ads.images.order', $ad->id) }}">
                                @csrf
                                @method('PATCH')
                                @foreach ($up as $id)
                                    <input type="hidden" name="ids[]" value="{{ $id }}">
                                @endforeach
                                <button type="submit">{{ __('ads.images.move_up') }}</button>
                            </form>
                        @endif
                        @if ($index < $count - 1)
                            <form method="POST" action="{{ route('panel.ads.images.order', $ad->id) }}">
                                @csrf
                                @method('PATCH')
                                @foreach ($down as $id)
                                    <input type="hidden" name="ids[]" value="{{ $id }}">
                                @endforeach
                                <button type="submit">{{ __('ads.images.move_down') }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('panel.ads.images.destroy', [$ad->id, $image['id']]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit">{{ __('ads.images.delete') }}</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif

    @if ($canManageImages && $count < $maxImages)
        <form method="POST" action="{{ route('panel.ads.images.store', $ad->id) }}" enctype="multipart/form-data">
            @csrf
            <label>
                {{ __('ads.images.choose') }}
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
            </label>
            <p><small>{{ __('ads.images.hint', [
                'width' => $imageLimits->minWidth,
                'height' => $imageLimits->minHeight,
                'max' => $imageLimits->maxMegabytes(),
                'count' => $maxImages,
            ]) }}</small></p>
            <button type="submit">{{ __('ads.images.upload') }}</button>
        </form>
    @endif
</section>

<style>
    .ad-images ol { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; }
    .ad-images img { max-width: 100%; height: auto; display: block; }
</style>
