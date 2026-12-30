@if(auth()->user()->can('product_return.view'))
<a href="{{ route('product-return.show', $return->id) }}" class="btn btn-xs btn-info">
    <i class="fa fa-eye"></i>
</a>
@endif

@if(auth()->user()->can('product_return.edit'))
<a href="{{ route('product-return.edit', $return->id) }}" class="btn btn-xs btn-warning">
    <i class="fa fa-edit"></i>
</a>
@endif

@if(auth()->user()->can('product_return.delete'))
<form method="POST" action="{{ route('product-return.destroy', $return->id) }}" style="display:inline;">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('{{ __('lang_v1.confirm_delete') }}')">
        <i class="fa fa-trash"></i>
    </button>
</form>
@endif
