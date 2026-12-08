@props(['action', 'q', 'label', 'placeholder'])
<form class="catalog-search booking-search" role="search" method="get" action="{{ $action }}">
    <label class="visually-hidden" for="booking-search">{{ $label }}</label>
    <div class="catalog-search-wrap">
        <span class="catalog-search-ico" aria-hidden="true">⌕</span>
        <input type="search" id="booking-search" name="q" maxlength="100" value="{{ $q }}" placeholder="{{ $placeholder }}">
    </div>
    <button class="btn btn-secondary" type="submit">Buscar</button>
    @if($q !== '')<a class="linkish" href="{{ $action }}">Quitar filtro</a>@endif
</form>
