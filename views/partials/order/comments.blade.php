@php
    use Seiger\sCommerce\Services\OrderDetails;
    $notes = array_reverse($notes);
    if (trim((string)$item->comment) !== '') {
        $notes[] = ['comment' => $item->comment, 'timestamp' => $item->created_at, 'customer' => true];
    }
@endphp
<section class="sc-card so-comments">
    <div class="so-bar">
        <h3>@lang('sCommerce::global.comments_and_notes')</h3>
        @if($canEdit)<button type="button" class="so-btn so-primary" data-add-note>@svg('tabler-plus')@lang('sCommerce::global.add')</button>@endif
    </div>
    @if($canEdit)
        <input type="hidden" name="note_markdown" value="1">
        <label class="so-note">
            <textarea class="so-input" name="note" rows="1" maxlength="10000" aria-label="@lang('sCommerce::global.add_comment')" placeholder=" "></textarea>
            <span aria-hidden="true">@lang('sCommerce::order.comment')</span>
        </label>
        <div data-note-preview hidden><span data-pending-text></span><button type="button" class="so-link" data-edit-note aria-label="@lang('global.edit')">@svg('tabler-pencil')</button></div>
    @endif
    @foreach($notes as $note)
        @php
            $author = (int)($note['user_id'] ?? 0);
            $customer = !empty($note['customer']);
        @endphp
        <article class="so-event">
            <time>@if($customer)@svg('tabler-user')@else @svg('tabler-clock')@endif {{OrderDetails::date($note['timestamp'] ?? null)}}</time>
            <div><strong>{{$customer && $fullName !== '' ? $fullName : $managerName($author)}}</strong>
                <div class="so-message">{{$customer ? (string)$note['comment'] : OrderDetails::note((string)($note['comment'] ?? ''), !empty($note['markdown']))}}</div>
            </div>
        </article>
    @endforeach
</section>
