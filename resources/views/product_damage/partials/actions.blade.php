@if(auth()->user()->can('product_damage.view'))
<a href="{{ route('product-damage.show', $damage->id) }}" class="btn btn-xs btn-info">
    <i class="fa fa-eye"></i>
</a>
@endif

@if(auth()->user()->can('product_damage.edit'))
<a href="{{ route('product-damage.edit', $damage->id) }}" class="btn btn-xs btn-warning">
    <i class="fa fa-edit"></i>
</a>
@endif

@if(auth()->user()->can('product_damage.approve') && $damage->status === 'pending')
<form method="POST" action="{{ route('product-damage.approve', $damage->id) }}" style="display:inline;">
    @csrf
    <button type="submit" class="btn btn-xs btn-success" title="{{ __('lang_v1.approve') }}">
        <i class="fa fa-check"></i>
    </button>
</form>
@endif

@if(auth()->user()->can('product_damage.delete'))
<form method="POST" action="{{ route('product-damage.destroy', $damage->id) }}" style="display:inline;">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('{{ __('lang_v1.confirm_delete') }}')">
        <i class="fa fa-trash"></i>
    </button>
</form>
@endif
