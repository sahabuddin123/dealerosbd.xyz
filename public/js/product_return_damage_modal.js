// Product Return and Damage Modal JavaScript Helpers
// This file provides AJAX functions for integration with invoice edit modals

(function() {
    'use strict';

    window.ProductReturnDamage = window.ProductReturnDamage || {};

    /**
     * Load sell line details for modal
     */
    ProductReturnDamage.loadSellLineDetails = function(sellLineId, callback) {
        $.ajax({
            url: '/invoice/get-sell-line-details',
            type: 'GET',
            data: { sell_line_id: sellLineId },
            success: function(response) {
                if (response.success) {
                    if (callback) callback(response.data);
                }
            },
            error: function(xhr) {
                alert('Error loading sell line details');
                console.error(xhr);
            }
        });
    };

    /**
     * Load invoice summary (total returns and damages)
     */
    ProductReturnDamage.loadInvoiceSummary = function(invoiceId, callback) {
        $.ajax({
            url: '/invoice/get-invoice-summary',
            type: 'GET',
            data: { invoice_id: invoiceId },
            success: function(response) {
                if (response.success) {
                    if (callback) callback(response.data);
                }
            },
            error: function(xhr) {
                console.error('Error loading invoice summary', xhr);
            }
        });
    };

    /**
     * Save return from modal
     */
    ProductReturnDamage.saveReturnFromModal = function(data, callback) {
        $.ajax({
            url: '/invoice/save-return-from-modal',
            type: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    if (callback) callback(response);
                    alert(response.message);
                } else {
                    alert('Error: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                var error = xhr.responseJSON ? xhr.responseJSON.message : 'Error saving return';
                alert('Error: ' + error);
                console.error(xhr);
            }
        });
    };

    /**
     * Save damage from modal
     */
    ProductReturnDamage.saveDamageFromModal = function(data, callback) {
        $.ajax({
            url: '/invoice/save-damage-from-modal',
            type: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    if (callback) callback(response);
                    alert(response.message);
                } else {
                    alert('Error: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                var error = xhr.responseJSON ? xhr.responseJSON.message : 'Error saving damage';
                alert('Error: ' + error);
                console.error(xhr);
            }
        });
    };

    /**
     * Validate return quantity
     */
    ProductReturnDamage.validateReturnQty = function(sellLineQty, returnQty, alreadyReturned, alreadyDamaged) {
        var totalReturned = parseFloat(alreadyReturned || 0);
        var totalDamaged = parseFloat(alreadyDamaged || 0);
        var newReturn = parseFloat(returnQty || 0);
        var sold = parseFloat(sellLineQty || 0);

        // Check if new return exceeds available quantity
        if (totalReturned + newReturn > sold) {
            return {
                valid: false,
                message: 'Return quantity exceeds available quantity. Already returned: ' + totalReturned + ', Already damaged: ' + totalDamaged
            };
        }

        if (totalReturned + totalDamaged + newReturn > sold) {
            return {
                valid: false,
                message: 'Total returns + damages cannot exceed sold quantity'
            };
        }

        return { valid: true };
    };

    /**
     * Validate damage quantity
     */
    ProductReturnDamage.validateDamageQty = function(sellLineQty, damageQty, alreadyReturned, alreadyDamaged) {
        var totalReturned = parseFloat(alreadyReturned || 0);
        var totalDamaged = parseFloat(alreadyDamaged || 0);
        var newDamage = parseFloat(damageQty || 0);
        var sold = parseFloat(sellLineQty || 0);

        // Check if new damage exceeds available quantity
        if (totalDamaged + newDamage > sold) {
            return {
                valid: false,
                message: 'Damage quantity exceeds available quantity. Already returned: ' + totalReturned + ', Already damaged: ' + totalDamaged
            };
        }

        if (totalReturned + totalDamaged + newDamage > sold) {
            return {
                valid: false,
                message: 'Total returns + damages cannot exceed sold quantity'
            };
        }

        return { valid: true };
    };

    /**
     * Format currency for display
     */
    ProductReturnDamage.formatCurrency = function(value) {
        return parseFloat(value).toFixed(2);
    };

    /**
     * Calculate return value
     */
    ProductReturnDamage.calculateReturnValue = function(quantity, unitPrice) {
        var qty = parseFloat(quantity || 0);
        var price = parseFloat(unitPrice || 0);
        return (qty * price).toFixed(2);
    };

})();
