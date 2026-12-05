@props(['kind','query'])
<div data-gnd-search data-kind="{{ $kind }}" data-endpoint="{{ route('authorities.search') }}" class="note">
<label>GND-Recherche <input class="input" type="search" data-gnd-query value="{{ $query }}" maxlength="150"></label>
<button type="button" class="btn btn-outline" data-gnd-button>Normdaten suchen</button>
<p role="status" class="help" data-gnd-status>Suchbegriff wird an lobid-gnd übermittelt.</p>
<div data-gnd-results></div>
</div>
