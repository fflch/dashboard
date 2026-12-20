{{-- Período opcional das buscas de investigação --}}
<label class="small mr-1 mb-1">de</label>
<input type="date" name="de" value="{{ $de?->format('Y-m-d') }}" class="form-control form-control-sm mr-1 mb-1">
<label class="small mr-1 mb-1">até</label>
<input type="date" name="ate" value="{{ $ate?->format('Y-m-d') }}" class="form-control form-control-sm mr-2 mb-1">
