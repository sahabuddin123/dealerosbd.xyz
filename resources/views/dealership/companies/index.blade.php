@extends('layouts.app')
@section('title', __('dealership.companies'))

@section('content')
    <section class="content-header">
        <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('dealership.companies')
            <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold">@lang('dealership.manage_companies') (20-30+ Principals)</small>
        </h1>
    </section>

    <section class="content">
        @component('components.widget', ['class' => 'box-primary', 'title' => __('dealership.companies')])
            @slot('tool')
                <div class="box-tools" style="display: flex; gap: 8px;">
                    <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getproductSellReport']) }}" 
                        class="btn btn-info" style="font-weight: 700; border-radius: 6px;">
                        <i class="fa fa-chart-line"></i> Product Sell Report
                    </a>
                    <button type="button" class="btn btn-success btn-sync-brands-companies" 
                        title="Synchronize all Product Brands into Dealership Companies">
                        <i class="fa fa-sync"></i> Sync All Brands as Companies
                    </button>
                    <button type="button" class="btn btn-primary btn-modal" 
                        data-href="{{action([\App\Http\Controllers\DealershipController::class, 'companiesCreate'])}}" 
                        data-container=".company_modal">
                        <i class="fa fa-plus"></i> @lang('messages.add')
                    </button>
                </div>
            @endslot

            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="dealership_companies_table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>@lang('dealership.company_name')</th>
                            <th>@lang('dealership.company_code')</th>
                            <th>@lang('dealership.linked_supplier')</th>
                            <th>@lang('dealership.contact_person')</th>
                            <th>@lang('contact.mobile')</th>
                            <th>@lang('dealership.commission_percent')</th>
                            <th>Current Stock Value (৳)</th>
                            <th>Status</th>
                            <th>@lang('messages.action')</th>
                        </tr>
                    </thead>
                </table>
            </div>
        @endcomponent

        <div class="modal fade company_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
    </section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function(){
        var companies_table = $('#dealership_companies_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{action([\App\Http\Controllers\DealershipController::class, 'companiesIndex'])}}',
            columnDefs: [
                {
                    targets: [6, 7, 8],
                    orderable: false,
                    searchable: false,
                },
            ],
            columns: [
                { data: 'name', name: 'name' },
                { data: 'code', name: 'code' },
                { data: 'supplier_name', name: 'supplier.name' },
                { data: 'contact_person', name: 'contact_person' },
                { data: 'mobile', name: 'mobile' },
                { data: 'default_commission_percent', name: 'default_commission_percent' },
                { data: 'current_stock_value', name: 'current_stock_value', className: 'text-right' },
                { data: 'is_active', name: 'is_active', className: 'text-center' },
                { data: 'action', name: 'action', className: 'text-center' }
            ]
        });

        $(document).on('click', '.btn-sync-brands-companies', function(e){
            e.preventDefault();
            var btn = $(this);

            swal({
                title: "Sync All Brands as Companies?",
                text: "This will convert and link all registered Product Brands into Dealership Companies/Principals and map products automatically.",
                icon: "info",
                buttons: {
                    cancel: true,
                    confirm: {
                        text: "Yes, Sync Now!",
                        value: true,
                        visible: true,
                        className: "btn btn-primary",
                        closeModal: false
                    }
                },
                dangerMode: false,
            }).then((willSync) => {
                if (willSync) {
                    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Syncing...');
                    $.ajax({
                        method: 'POST',
                        url: '{{action([\App\Http\Controllers\DealershipController::class, "companiesSyncAllBrands"])}}',
                        dataType: 'json',
                        data: {
                            _token: '{{csrf_token()}}'
                        },
                        success: function(result){
                            btn.prop('disabled', false).html('<i class="fa fa-sync"></i> Sync All Brands as Companies');
                            if(result.success === true){
                                swal("Success!", result.msg, "success");
                                companies_table.ajax.reload();
                            } else {
                                swal("Error!", result.msg, "error");
                            }
                        },
                        error: function(xhr){
                            btn.prop('disabled', false).html('<i class="fa fa-sync"></i> Sync All Brands as Companies');
                            swal("Error!", "Failed to synchronize Brands with Companies.", "error");
                        }
                    });
                }
            });
        });

        $(document).on('submit', 'form#company_add_form, form#company_edit_form', function(e){
            e.preventDefault();
            var data = $(this).serialize();
            $.ajax({
                method: $(this).attr('method'),
                url: $(this).attr('action'),
                dataType: 'json',
                data: data,
                success: function(result){
                    if(result.success === true){
                        $('div.company_modal').modal('hide');
                        toastr.success(result.msg);
                        companies_table.ajax.reload();
                    } else {
                        toastr.error(result.msg);
                    }
                }
            });
        });

        $(document).on('click', 'button.delete_company_button', function(){
            swal({
                title: LANG.sure,
                text: LANG.confirm_delete_model,
                icon: "warning",
                buttons: true,
                dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    var href = $(this).data('href');
                    $.ajax({
                        method: "DELETE",
                        url: href,
                        dataType: "json",
                        success: function(result){
                            if(result.success === true){
                                toastr.success(result.msg);
                                companies_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });
    });
</script>
@endsection
