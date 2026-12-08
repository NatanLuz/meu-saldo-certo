@props(['suggestions'])

@foreach ($suggestions as $type => $names)
    <datalist id="category-options-{{ $type }}">
        @foreach ($names as $name)
            <option value="{{ $name }}"></option>
        @endforeach
    </datalist>
@endforeach
