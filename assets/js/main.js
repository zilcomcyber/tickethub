document.addEventListener('DOMContentLoaded', function() {
    console.log(`${APP_NAME_JS} site - DOM fully loaded and parsed`);

    // --- Global Message Display Function ---
    // This function creates and displays a temporary message at the top of the screen.
    // It's used for JavaScript-triggered notifications, not for PHP session messages
    // which are rendered directly by includes/header.php.
    function showCustomMessage(message, type = 'info', duration = 5000, redirectUrl = null) {
        const container = document.getElementById('globalMessageContainer');
        if (!container) {
            console.error("Global message container not found.");
            alert(message); // Fallback to simple alert
            if (redirectUrl) setTimeout(() => { window.location.href = redirectUrl; }, duration);
            return;
        }

        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show fixed-top-message`;
        alertDiv.setAttribute('role', 'alert');
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        `;
        container.appendChild(alertDiv);

        // Auto-hide
        const timeoutId = setTimeout(() => {
            // Check if alertDiv is still in the DOM before trying to remove
            if (alertDiv.parentNode) {
                // Use Bootstrap's alert 'close' method for proper dismissal if available
                if (typeof $ !== 'undefined' && $.fn.alert) {
                    $(alertDiv).alert('close');
                } else {
                    alertDiv.remove();
                }
            }
            if (redirectUrl) {
                window.location.href = redirectUrl;
            }
        }, duration);

        // Store timeout ID in case we need to clear it
        alertDiv.setAttribute('data-timeout-id', timeoutId.toString());
    }
    // Expose it globally if needed by other scripts, or keep it local
    window.showCustomMessage = showCustomMessage;


    // --- Sidebar Toggle Logic ---
    const sidebar = document.getElementById('sidebar');
    const sidebarToggler = document.querySelector('[data-toggle="offcanvas"]');
    let sidebarOverlay = null;

    function createOverlay() {
        if (!document.getElementById('sidebarOverlay')) {
            const overlay = document.createElement('div');
            overlay.id = 'sidebarOverlay';
            overlay.className = 'sidebar-overlay';
            document.body.appendChild(overlay);
            overlay.addEventListener('click', toggleSidebar);
            return overlay;
        }
        return document.getElementById('sidebarOverlay');
    }

    function toggleSidebar() {
        if (sidebar) {
            sidebar.classList.toggle('show');
            if (!sidebarOverlay) {
                sidebarOverlay = createOverlay();
            }
            if (sidebarOverlay) {
                sidebarOverlay.classList.toggle('show');
            }
        }
    }

    if (sidebarToggler && sidebar) {
        sidebarToggler.addEventListener('click', toggleSidebar);
    }

    // --- Scroll-to-Top Button Logic ---
    const scrollToTopBtn = document.getElementById("scrollToTopBtn");
    function handleScrollToTopVisibility() {
        if (scrollToTopBtn) {
            if (document.body.scrollTop > 30 || document.documentElement.scrollTop > 30) {
                scrollToTopBtn.style.display = "block";
            } else {
                scrollToTopBtn.style.display = "none";
            }
        }
    }
    if (scrollToTopBtn) {
        window.addEventListener('scroll', handleScrollToTopVisibility);
        handleScrollToTopVisibility(); // Check on page load
        scrollToTopBtn.addEventListener('click', function() {
            window.scrollTo({top: 0, behavior: 'smooth'});
        });
    }

    // --- Live Chat Button Scroll Visibility ---
    const liveChatBtnGlobal = document.getElementById("liveChatBtn");
    function handleLiveChatButtonVisibility() {
        if (liveChatBtnGlobal) {
            if (document.body.scrollTop > 50 || document.documentElement.scrollTop > 50) {
                liveChatBtnGlobal.style.display = "flex"; // Use flex as it's styled as a flex container
            } else {
                liveChatBtnGlobal.style.display = "none";
            }
        }
    }
    if (liveChatBtnGlobal) {
        window.addEventListener('scroll', handleLiveChatButtonVisibility);
        handleLiveChatButtonVisibility(); // Check on page load
    }


    // --- Other JS Logic (Non-Chat Specific) ---
    const mpesaPhoneInputs = document.querySelectorAll('input[type="tel"][name*="mpesa_phone"]');
    mpesaPhoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
             const pattern = /^0[71]\d{8}$/;
             if (e.target.value && !pattern.test(e.target.value)) {
                e.target.setCustomValidity("Use format 07xxxxxxxx or 01xxxxxxxx.");
             } else {
                 e.target.setCustomValidity("");
             }
        });
        input.addEventListener('blur', function(e) {
             if(e.target.reportValidity){ // Check if method exists
                e.target.reportValidity();
            }
        });
    });

     const signupPhoneInput = document.getElementById('phone_number');
     if (signupPhoneInput) {
         signupPhoneInput.addEventListener('input', function(e) {
             const pattern = /^\+?\d{10,15}$/;
             if (e.target.value && !pattern.test(e.target.value)) {
                 e.target.setCustomValidity("Please enter a valid phone number (10-15 digits, optional '+').");
             } else {
                 e.target.setCustomValidity("");
             }
         });
         signupPhoneInput.addEventListener('blur', function(e) {
             if(e.target.reportValidity){
                 e.target.reportValidity();
             }
         });
     }

    const referralCodeInputSignup = document.getElementById('referral_code');
    if (referralCodeInputSignup && referralCodeInputSignup.value.trim() !== '') {
        referralCodeInputSignup.readOnly = true;
        referralCodeInputSignup.disabled = true; // Also disable to prevent form submission
    }


    const deleteForms = document.querySelectorAll('form[onsubmit*="confirm"]');
    deleteForms.forEach(form => {
        form.addEventListener('submit', function(event) {
            // Extract message from the onsubmit attribute. This is a bit fragile.
            const messageMatch = form.getAttribute('onsubmit')?.match(/confirm\('([^']+)'\)/);
            const confirmationMessage = messageMatch && messageMatch[1] ? messageMatch[1] : "Are you sure you want to perform this action?";
            if (!confirm(confirmationMessage)) {
                event.preventDefault();
            }
        });
    });

    const togglePasswordButtons = document.querySelectorAll('.toggle-password');
    togglePasswordButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.dataset.target;
            const passwordInput = document.getElementById(targetId);
            if (passwordInput) {
                const icon = button.querySelector('i.fas');
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    if (icon) icon.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    if (icon) icon.classList.replace('fa-eye-slash', 'fa-eye');
                }
            }
        });
    });

    // Purchase Modal Logic
    if (typeof $ !== 'undefined' && $.fn.modal) { // Check for jQuery and Bootstrap modal
        const purchaseModalJq = $('#purchaseModal');
        const paymentCountrySelect = $('#payment_country');
        const dynamicPaymentInstructionsWrapper = $('#dynamicPaymentInstructionsWrapper');
        const dynamicPaymentInstructionsDiv = $('#dynamicPaymentInstructions');
        const otherCountryInstructionsDiv = $('#otherCountryInstructions');
        const otherCountryPlanNameSpan = $('#otherCountryPlanName');
        const otherCountryPlanPriceSpan = $('#otherCountryPlanPrice');
        const modalTicketPriceDisplay = $('#modalTicketPriceDisplay'); // For displaying converted price

        const paymentMethodsGroupDiv = $('#paymentMethodsGroup');
        const walletPaymentFieldsDiv = $('#walletPaymentFields');
        const mpesaTransactionCodeGroup = $('#mpesaTransactionCodeGroup');
        const mpesaTransactionCodeInput = $('#mpesa_transaction_code_purchase');
        const paymentWalletRadio = $('#payment_wallet');
        const paymentMpesaRadio = $('#payment_mpesa');
        const walletInsufficientFundsMsg = $('#walletInsufficientFundsMsg');
        const walletPaymentOptionBalanceText = $('#walletPaymentOptionBalanceText');
        const submitPurchaseBtn = $('#submitPurchaseBtn');
        const modalUserWalletBalanceDisplay = $('#modalUserWalletBalanceDisplay');

        let currentPlanNameForModal = 'Plan Name';
        let currentPlanPriceKSHRawForModal = 0; // Always store KSH value here

        // Kenya-only payment instructions
        const paymentInstructionsTemplate = `
            <p class="font-weight-bold mb-1">M-Pesa Payment Instructions for Kenya:</p>
            <ol class="small">
                <li>Go to your M-Pesa menu.</li>
                <li>Select "Send Money".</li>
                <li>Enter Phone Number: <strong>${MPESA_NUMBER_KE_JS}</strong></li>
                <li>Enter Amount: <strong class="dynamic-converted-amount">{PLAN_PRICE_DISPLAY}</strong></li>
                <li>Enter your M-Pesa PIN and confirm the transaction.</li>
                <li>You will receive an SMS confirmation from M-Pesa containing a Transaction Code.</li>
            </ol>
        `;

        function getDisplayPrice(kshAmount) {
            return `Ksh ${kshAmount.toFixed(2)}`;
        }


        function updatePaymentOptionsVisibility() {
            walletPaymentFieldsDiv.hide();
            $('#mpesaDirectPaymentFields').show();
            $('#sendPaymentRequestBtn').show();
            submitPurchaseBtn.hide(); // Hide manual form submission

            const planPriceDisplay = getDisplayPrice(currentPlanPriceKSHRawForModal);
            modalTicketPriceDisplay.text(planPriceDisplay);
            $('#modalTicketPriceConfirm').text(planPriceDisplay);

            // Update payment instructions with current plan price
            const instructionsHtml = paymentInstructionsTemplate.replace('{PLAN_PRICE_DISPLAY}', planPriceDisplay);
            dynamicPaymentInstructionsDiv.html(instructionsHtml);

            evaluateWalletOption(); // Check wallet option availability
            $('input[name="payment_method"]:checked').trigger('change');
        }

        function evaluateWalletOption() {
            // Wallet option is available if user is logged in
            if (LOGGED_IN_USER_ID_JS) {
                paymentWalletRadio.closest('.form-check').show();
                const planPriceKSH = parseFloat(currentPlanPriceKSHRawForModal);
                // Get current wallet balance from the data attribute set on modal show
                const userNetWalletBalance = parseFloat(purchaseModalJq.data('current-user-wallet-balance') || '0');

                if (!isNaN(planPriceKSH) && !isNaN(userNetWalletBalance) && userNetWalletBalance >= planPriceKSH) {
                    paymentWalletRadio.prop('disabled', false);
                    walletInsufficientFundsMsg.addClass('d-none');
                } else {
                    paymentWalletRadio.prop('disabled', true);
                    if (!isNaN(planPriceKSH) && !isNaN(userNetWalletBalance) && userNetWalletBalance < planPriceKSH) {
                       walletInsufficientFundsMsg.html('Insufficient net balance (Ksh ' + userNetWalletBalance.toFixed(2) + ') for this plan.').removeClass('d-none');
                    } else {
                       walletInsufficientFundsMsg.addClass('d-none');
                    }
                    // If wallet was checked but becomes disabled, switch to M-Pesa direct
                    if (paymentWalletRadio.is(':checked')) {
                        $('#payment_mpesa_direct').prop('checked', true).trigger('change');
                    }
                }
            } else {
                // Hide wallet option if not logged in
                paymentWalletRadio.closest('.form-check').hide();
                walletInsufficientFundsMsg.addClass('d-none');
                $('#payment_mpesa_direct').prop('checked', true); // Default to M-Pesa direct if not logged in
            }
             // Explicitly trigger change event on the (potentially newly) checked radio button
             $('input[name="payment_method"]:checked').trigger('change');
        }


        function updatePurchaseModal(modal, planId, planName, planPriceKSH, userNetWalletBalanceRaw) {
             currentPlanNameForModal = planName || 'Plan Name';
             var planPriceRawFloat = parseFloat(planPriceKSH);
             currentPlanPriceKSHRawForModal = !isNaN(planPriceRawFloat) ? planPriceRawFloat : 0;

             var userNetWalletBalanceFloat = parseFloat(userNetWalletBalanceRaw);
             // Store the fetched userNetWalletBalance on the modal itself for evaluateWalletOption
             purchaseModalJq.data('current-user-wallet-balance', !isNaN(userNetWalletBalanceFloat) ? userNetWalletBalanceFloat : 0);

             modal.find('#modalTicketName').text(currentPlanNameForModal);
             modal.find('#modalTicketNameConfirm').text(currentPlanNameForModal);
             modal.find('#modalTicketIdInput').val(planId);
             modal.find('#modalTicketPriceInput').val(currentPlanPriceKSHRawForModal); // This hidden input always sends KSH

             mpesaTransactionCodeInput.val('').removeClass('is-invalid').next('.invalid-feedback').remove();

             if (modalUserWalletBalanceDisplay.length) {
                 modalUserWalletBalanceDisplay.text(!isNaN(userNetWalletBalanceFloat) ? userNetWalletBalanceFloat.toFixed(2) : '0.00');
             }
             if (walletPaymentOptionBalanceText.length) {
                 walletPaymentOptionBalanceText.text('Available: Ksh ' + (!isNaN(userNetWalletBalanceFloat) ? userNetWalletBalanceFloat.toFixed(2) : '0.00'));
             }

            updatePaymentOptionsVisibility();
        }


        purchaseModalJq.on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget); // Button that triggered the modal

            if(button.length > 0) { // Make sure a button triggered it
                 var planId = button.data('ticket-id');
                 var planName = button.data('ticket-name');
                 var planPriceKSH = button.data('ticket-price'); // This should be KSH
                 var userNetWalletBalanceRaw = LOGGED_IN_USER_ID_JS ? button.data('user-wallet-balance') : 0;
                 updatePurchaseModal($(this), planId, planName, planPriceKSH, userNetWalletBalanceRaw);
            } else {
                // Fallback if modal opened programmatically without a button (less likely here)
                console.warn("Purchase modal shown without a related target button. Defaulting values.");
                updatePurchaseModal($(this), '', 'N/A', 0, 0);
            }
        });

        $('input[name="payment_method"]').on('change', function() {
            const selectedPaymentMethod = this.value;

            // Hide all specific sections first
            mpesaTransactionCodeGroup.hide();
            walletPaymentFieldsDiv.hide();
            dynamicPaymentInstructionsWrapper.hide();
            $('#mpesaDirectPaymentFields').hide();
            $('#sendPaymentRequestBtn').hide();
            submitPurchaseBtn.show(); // Ensure standard submit button is visible by default

            if (selectedPaymentMethod === 'wallet') {
                walletPaymentFieldsDiv.show();
                mpesaTransactionCodeInput.prop('required', false);
                submitPurchaseBtn.text('Submit Wallet Purchase Request');
                $('#walletPaymentAmountConfirm').text(getDisplayPrice(currentPlanPriceKSHRawForModal));
            } else if (selectedPaymentMethod === 'mpesa') {
                dynamicPaymentInstructionsWrapper.show();
                mpesaTransactionCodeGroup.show();
                mpesaTransactionCodeInput.prop('required', true);
                submitPurchaseBtn.text('Submit M-Pesa Code & Request Activation');
            } else if (selectedPaymentMethod === 'mpesa_direct') {
                $('#mpesaDirectPaymentFields').show();
                $('#sendPaymentRequestBtn').show();
                submitPurchaseBtn.hide();
            }
        });

        $(document).on('click', '.homepage-buy-ticket-btn, .btn-purchase-modal', function(event) {
            const button = $(this);
            const isLoggedIn = button.data('is-logged-in') === true || String(button.data('is-logged-in')) === 'true';
            const loginUrl = button.data('login-url'); // Should be BASE_URL_JS + 'login.php'
            const modalTargetSelector = button.data('target'); // e.g., #purchaseModal

            if (!isLoggedIn) {
                event.preventDefault();
                event.stopPropagation(); // Stop modal from opening if it's a data-target
                 if (window.showCustomMessage) {
                     window.showCustomMessage("You must be logged in to rent a plan. Redirecting to login...", "error", 4000, loginUrl);
                 } else {
                    alert("You must be logged in to rent a plan. Redirecting to login...");
                    if (loginUrl) {
                        setTimeout(() => { window.location.href = loginUrl; }, 1500);
                    } else { console.error("Login URL not found on button."); }
                 }
                return false;
            } else {
                // If logged in, proceed to show the modal (Bootstrap handles this via data-toggle/data-target)
                // If modal needs to be shown programmatically, ensure target selector is valid:
                const targetModal = $(modalTargetSelector || '#purchaseModal');
                if (targetModal.length && typeof $ !== 'undefined' && $.fn.modal) {
                    targetModal.modal('show'); // Explicitly show if not handled by data attributes
                } else {
                     console.error("Purchase modal (" + (modalTargetSelector || '#purchaseModal') + ") not found or jQuery/Bootstrap modal unavailable.");
                }
            }
        });


         const purchaseForm = $('#purchasePlanForm');
         if(purchaseForm.length){
             purchaseForm.on('submit', function(event){
                 const selectedPaymentMethod = $('input[name="payment_method"]:checked').val();
                 
                 if (selectedPaymentMethod === 'mpesa' && mpesaTransactionCodeInput.length) {
                     const code = mpesaTransactionCodeInput.val();
                     const pattern = /^[A-Z0-9]{10,15}$/;
                     if(!pattern.test(code)){
                         mpesaTransactionCodeInput.addClass('is-invalid');
                         mpesaTransactionCodeInput.next('.invalid-feedback').remove();
                         mpesaTransactionCodeInput.after('<div class="invalid-feedback">Enter a valid 10-15 character Transaction Code (uppercase letters and numbers).</div>');
                         event.preventDefault();
                         return false;
                     }
                     mpesaTransactionCodeInput.removeClass('is-invalid').next('.invalid-feedback').remove();
                 }
                 
                 if (selectedPaymentMethod === 'mpesa_manual') {
                     const manualCodeInput = $('#manual_mpesa_code');
                     const code = manualCodeInput.val();
                     const pattern = /^[A-Z0-9]{10,15}$/;
                     if(!pattern.test(code)){
                         manualCodeInput.addClass('is-invalid');
                         manualCodeInput.next('.invalid-feedback').remove();
                         manualCodeInput.after('<div class="invalid-feedback">Enter a valid 10-15 character M-Pesa Transaction Code.</div>');
                         event.preventDefault();
                         return false;
                     }
                     manualCodeInput.removeClass('is-invalid').next('.invalid-feedback').remove();
                 }
             });

             // Input event for M-Pesa code (auto uppercase and clear validation)
             mpesaTransactionCodeInput.on('input', function() {
                this.value = this.value.toUpperCase();
                 if (mpesaTransactionCodeInput.hasClass('is-invalid')) {
                     mpesaTransactionCodeInput.removeClass('is-invalid').next('.invalid-feedback').remove();
                 }
             });

             // Auto-uppercase for manual payment code
             $(document).on('input', '#manual_mpesa_code', function() {
                 this.value = this.value.toUpperCase();
                 if ($(this).hasClass('is-invalid')) {
                     $(this).removeClass('is-invalid').next('.invalid-feedback').remove();
                 }
             });

             // Handle payment method changes
             $('input[name="payment_method"]').on('change', function() {
                 const paymentMethod = $(this).val();
                 const mpesaDirectFields = $('#mpesaDirectPaymentFields');
                 const dynamicInstructions = $('#dynamicPaymentInstructionsWrapper');
                 const manualInstructions = $('#manualPaymentInstructions');
                 const sendPaymentBtn = $('#sendPaymentRequestBtn');
                 const submitBtn = $('#submitPurchaseBtn');

                 if (paymentMethod === 'mpesa_direct') {
                     mpesaDirectFields.show();
                     dynamicInstructions.hide();
                     manualInstructions.hide();
                     sendPaymentBtn.show();
                     submitBtn.hide();
                     submitBtn.html('<i class="fas fa-paper-plane mr-2"></i>Send Payment Request');
                 } else if (paymentMethod === 'mpesa_manual') {
                     mpesaDirectFields.hide();
                     dynamicInstructions.hide();
                     manualInstructions.show();
                     sendPaymentBtn.hide();
                     submitBtn.show();
                     submitBtn.html('<i class="fas fa-check mr-2"></i>Complete Payment');
                     // Update amount display
                     $('.manual-payment-amount').text(getDisplayPrice(currentPlanPriceKSHRawForModal));
                 } else if (paymentMethod === 'mpesa') {
                     mpesaDirectFields.hide();
                     dynamicInstructions.show();
                     manualInstructions.hide();
                     sendPaymentBtn.hide();
                     submitBtn.show();
                     submitBtn.html('<i class="fas fa-paper-plane mr-2"></i>Submit M-Pesa Code & Request Activation');
                 } else { // wallet or other methods
                     mpesaDirectFields.hide();
                     dynamicInstructions.hide();
                     manualInstructions.hide();
                     sendPaymentBtn.hide();
                     submitBtn.show();
                     submitBtn.html('<i class="fas fa-paper-plane mr-2"></i>Request Activation');
                 }
             });

             // Handle direct M-Pesa payment request
             $('#sendPaymentRequestBtn').on('click', function() {
                 const phone = $('#mpesa_phone_direct').val();
                 const ticketId = $('#modalTicketIdInput').val();
                 const amount = $('#modalTicketPriceInput').val();

                 if (!phone || !ticketId || !amount) {
                     alert('Please fill all required fields');
                     return;
                 }

                 if (!phone.match(/^0[71]\d{8}$/)) {
                     alert('Please enter a valid phone number (07xxxxxxxx or 01xxxxxxxx)');
                     return;
                 }

                 const btn = $(this);
                 const originalText = btn.text();
                 btn.text('Sending...').prop('disabled', true);

                 $.ajax({
                     url: BASE_URL_JS + 'actions/initiate_mpesa_payment.php',
                     type: 'POST',
                     data: {
                         csrf_token: CSRF_TOKEN_JS,
                         ticket_level_id: ticketId,
                         phone_number: phone,
                         amount: amount
                     },
                     dataType: 'json',
                     success: function(response) {
                         if (response.success) {
                             alert(response.message);
                             $('#purchaseModal').modal('hide');
                             // Optionally redirect to a status page
                             window.location.href = BASE_URL_JS + 'tickets.php';
                         } else {
                             if (response.fallback_required && response.error_code === 'NETWORK_UNAVAILABLE') {
                                 // Network unavailable, suggest manual payment
                                 if (confirm('Automatic payment is currently unavailable. Would you like to use Manual M-Pesa Payment instead?')) {
                                     $('#payment_mpesa_manual').prop('checked', true);
                                     $('#payment_mpesa_manual').trigger('change');
                                 }
                             } else {
                                 alert('Error: ' + response.message);
                             }
                         }
                     },
                     error: function() {
                         alert('Failed to send payment request. Please try again.');
                     },
                     complete: function() {
                         btn.text(originalText).prop('disabled', false);
                     }
                 });
             });
         }
    } else {
        // Fallback if jQuery or Bootstrap modal is not loaded
        console.error("jQuery or Bootstrap modal is not loaded. Modals and related functionality might be affected.");
        document.querySelectorAll('[data-toggle="modal"]').forEach(button => {
            button.addEventListener('click', function(event){
                event.preventDefault();
                alert("Error: Modal functionality is currently unavailable. Please ensure JavaScript is enabled and the page is fully loaded.");
            });
        });
    }

     // --- Withdrawal Modal JS ---
     const withdrawModalEl = document.getElementById('withdrawModal');
     const withdrawButton = document.getElementById('withdrawBtn'); // The button that opens the modal
     if (withdrawModalEl && withdrawButton) {
         if (typeof $ !== 'undefined' && $.fn.modal) { // Check for jQuery and Bootstrap
            $('#withdrawModal').on('show.bs.modal', function () {
                // `this` is the modal element
                const buttonEl = $('#withdrawBtn'); // Re-select to ensure it's the one that triggered
                const totalAvailable = parseFloat(buttonEl.data('available-total') || '0');
                const commAvailable = parseFloat(buttonEl.data('available-comm') || '0');
                const profitAvailable = parseFloat(buttonEl.data('available-profit') || '0');
                const minWithdrawalValue = parseFloat(MIN_WITHDRAWAL_JS || '0'); // MIN_WITHDRAWAL_JS from footer

                const amountInput = document.getElementById('withdrawal_amount');
                const availableTotalSpan = document.getElementById('modalAvailableWithdrawal');
                const availableCommSpan = document.getElementById('modalAvailableComm');
                const availableProfitSpan = document.getElementById('modalAvailableProfit');

                if(amountInput && availableTotalSpan && availableCommSpan && availableProfitSpan){
                    availableTotalSpan.textContent = totalAvailable.toFixed(2);
                    availableCommSpan.textContent = commAvailable.toFixed(2);
                    availableProfitSpan.textContent = profitAvailable.toFixed(2);
                    amountInput.max = totalAvailable.toFixed(2);
                    amountInput.min = minWithdrawalValue.toFixed(2);
                    amountInput.placeholder = `Min ${minWithdrawalValue.toFixed(2)}`;
                    amountInput.value = ''; // Clear previous value
                    amountInput.setCustomValidity(''); // Clear previous validation state
                     // Clear Bootstrap validation classes
                     $(amountInput).removeClass('is-invalid').next('.invalid-feedback').remove();
                } else {
                    console.error("One or more withdrawal modal internal elements not found.");
                }
            });

            // Client-side validation for withdrawal amount
            const amountInputForValidation = document.getElementById('withdrawal_amount');
            const mpesaInputWithdrawal = document.getElementById('mpesa_phone_number'); // For M-Pesa phone number

            if(amountInputForValidation){
                amountInputForValidation.addEventListener('input', function(e) {
                    const amount = parseFloat(e.target.value);
                    const maxAmount = parseFloat(e.target.max);
                    const minAmount = parseFloat(e.target.min);

                    // Clear previous validation state
                    $(e.target).removeClass('is-invalid').next('.invalid-feedback').remove();
                    e.target.setCustomValidity(''); // Clear native validation message

                    if (isNaN(amount)) {
                        // Allow empty or non-numeric input without immediate validation error during typing
                    } else if (amount < minAmount) {
                        e.target.setCustomValidity(`Minimum withdrawal is Ksh ${minAmount.toFixed(2)}`);
                    } else if (amount > maxAmount) {
                        e.target.setCustomValidity(`Amount cannot exceed available balance of Ksh ${maxAmount.toFixed(2)}`);
                    }
                    // Note: reportValidity() is called on blur or submit
                });
                 // Validate on blur
                 amountInputForValidation.addEventListener('blur', function(e) {
                      if(e.target.reportValidity){ // Check if method exists
                          e.target.reportValidity();
                         if (!e.target.checkValidity()) {
                            $(e.target).addClass('is-invalid');
                            $(e.target).next('.invalid-feedback').remove(); // Remove old one
                            $(e.target).after(`<div class="invalid-feedback">${e.target.validationMessage}</div>`);
                         } else {
                             $(e.target).removeClass('is-invalid').next('.invalid-feedback').remove();
                         }
                     }
                 });
            }
             // Client-side validation for M-Pesa phone number
             if(mpesaInputWithdrawal){
                 mpesaInputWithdrawal.addEventListener('input', function(e) {
                     const pattern = /^0[71]\d{8}$/;
                     $(e.target).removeClass('is-invalid').next('.invalid-feedback').remove();
                     e.target.setCustomValidity('');
                     if (e.target.value && !pattern.test(e.target.value)) {
                         e.target.setCustomValidity("Use format 07xxxxxxxx or 01xxxxxxxx.");
                     }
                 });
                 mpesaInputWithdrawal.addEventListener('blur', function(e) {
                     if(e.target.reportValidity){
                        e.target.reportValidity();
                         if (!e.target.checkValidity()) {
                            $(e.target).addClass('is-invalid');
                             $(e.target).next('.invalid-feedback').remove();
                            $(e.target).after(`<div class="invalid-feedback">${e.target.validationMessage || 'Invalid phone format.'}</div>`);
                         } else {
                             $(e.target).removeClass('is-invalid').next('.invalid-feedback').remove();
                         }
                     }
                 });
             }

            // Form submission validation for withdrawal form
            const withdrawalForm = document.getElementById('withdrawalForm');
            if (withdrawalForm && amountInputForValidation && mpesaInputWithdrawal) {
                withdrawalForm.addEventListener('submit', function(e) {
                    let isFormValid = true;
                     // Trigger validation for all relevant fields
                     [amountInputForValidation, mpesaInputWithdrawal].forEach(input => {
                         if(input.reportValidity){ // Check if method exists
                            input.reportValidity(); // Show native validation bubbles
                             if (!input.checkValidity()) {
                                isFormValid = false;
                                $(input).addClass('is-invalid'); // Add Bootstrap class
                                $(input).next('.invalid-feedback').remove(); // Remove old one
                                $(input).after(`<div class="invalid-feedback">${input.validationMessage || 'Invalid input.'}</div>`); // Add Bootstrap feedback
                             } else {
                                 $(input).removeClass('is-invalid').next('.invalid-feedback').remove();
                             }
                         } else if(!input.checkValidity()){ // Fallback if reportValidity isn't supported (older browsers)
                             isFormValid = false;
                             // Basic alert, as Bootstrap styling for feedback won't show automatically
                             // alert(`Error in field: ${input.name || input.id}`);
                         }
                     });

                     if (!isFormValid) {
                         e.preventDefault(); // Stop form submission if any field is invalid
                     }
                });
            }

         } else {
             // Fallback if jQuery or Bootstrap modal is not available
             console.error("jQuery or Bootstrap modal is not available for Withdrawal Modal.");
             if (withdrawButton) { // Check if the button exists
                withdrawButton.addEventListener('click', function(e){
                    e.preventDefault();
                    alert("Error: Withdrawal modal functionality is currently unavailable. Please refresh or contact support.");
                });
             }
         }
     }

    // ClipboardJS for copy buttons
    if (typeof ClipboardJS !== 'undefined') {
        var clipboard = new ClipboardJS('.copy-btn'); // Initialize for all elements with class .copy-btn

        clipboard.on('success', function(e) {
            var triggerButton = e.trigger; // The button that was clicked
            var originalHtml = triggerButton.innerHTML; // Save original content (icon + text)
            var icon = triggerButton.querySelector('i.fas.fa-copy');
            if (icon) {
                icon.classList.remove('fa-copy');
                icon.classList.add('fa-check'); // Change icon to checkmark
            }

            // Change button text if it's 'Copy Link'
            // This part is specific to the dashboard and referrals page button text.
            // A more generic approach might be to use a data-attribute for "copied" text.
            let textNode = null;
            for(let i=0; i < triggerButton.childNodes.length; i++) {
                if(triggerButton.childNodes[i].nodeType === Node.TEXT_NODE && triggerButton.childNodes[i].textContent.trim() !== '') {
                    textNode = triggerButton.childNodes[i];
                    break;
                }
            }
            if(textNode && textNode.textContent.trim().toLowerCase() === 'copy link') {
                 textNode.textContent = ' Copied!'; // Add space for visual separation from icon
            } else if (textNode) { // If there's other text, just append
                 textNode.textContent = ' Copied!';
            }


            triggerButton.disabled = true; // Briefly disable button

            // Show feedback message (if corresponding element exists)
            var feedbackElementId = triggerButton.id === 'copyReferralLinkBtnReferrals' ? 'copyMessageReferrals' : (triggerButton.id === 'copyReferralLinkBtnDashboard' ? 'copyMessageDashboard' : null);
            var feedbackElement = feedbackElementId ? document.getElementById(feedbackElementId) : null;

            if (feedbackElement) {
                const originalFeedbackText = feedbackElement.getAttribute('data-original-text') || 'Link copied!';
                if(!feedbackElement.hasAttribute('data-original-text')) feedbackElement.setAttribute('data-original-text', feedbackElement.textContent);

                feedbackElement.textContent = 'Copied!';
                feedbackElement.classList.remove('text-danger');
                feedbackElement.classList.add('text-success');
                feedbackElement.style.display = 'inline'; // Or 'block' depending on layout
                setTimeout(function() {
                    feedbackElement.style.display = 'none';
                    feedbackElement.textContent = originalFeedbackText; // Reset text for next time
                }, 2000);
            }

            // Restore button to original state
            setTimeout(function() {
                triggerButton.innerHTML = originalHtml; // Restore original HTML (icon + text)
                triggerButton.disabled = false;
            }, 2000);

            e.clearSelection(); // Clear text selection
        });

        clipboard.on('error', function(e) {
            console.error('ClipboardJS: Failed to copy');
            var triggerButton = e.trigger;
            var feedbackElementId = triggerButton.id === 'copyReferralLinkBtnReferrals' ? 'copyMessageReferrals' : (triggerButton.id === 'copyReferralLinkBtnDashboard' ? 'copyMessageDashboard' : null);
            var feedbackElement = feedbackElementId ? document.getElementById(feedbackElementId) : null;

            if (feedbackElement) {
                const originalFeedbackText = feedbackElement.getAttribute('data-original-text') || 'Link copied!';
                if(!feedbackElement.hasAttribute('data-original-text')) feedbackElement.setAttribute('data-original-text', feedbackElement.textContent);

                feedbackElement.textContent = 'Failed to copy!';
                feedbackElement.classList.remove('text-success');
                feedbackElement.classList.add('text-danger');
                feedbackElement.style.display = 'inline';
                 setTimeout(function() {
                    feedbackElement.style.display = 'none';
                    feedbackElement.textContent = originalFeedbackText; // Reset
                }, 3000);
            } else {
                 // Fallback if no dedicated feedback element
                 // Consider using the showCustomMessage function or a simple alert
                 if (window.showCustomMessage) {
                     window.showCustomMessage("Failed to copy link. Please copy manually.", "error");
                 } else {
                    alert("Failed to copy link. Please copy manually.");
                 }
            }
        });
    } else {
        console.warn("ClipboardJS not loaded. Copy functionality for '.copy-btn' elements is disabled.");
        document.querySelectorAll('.copy-btn').forEach(btn => {
            btn.disabled = true;
            btn.title = "Copy functionality unavailable.";
        });
    }


      // --- Admin Confirm Deposit Search Page JS ---
      const extractedCodeInput = document.getElementById('mpesa_code_search_input'); // Input for M-Pesa code on confirm page
      const clearExtractedCodeButton = document.getElementById('clearMpesaForm'); // Button to clear that input
      const extractedCodeSearchForm = document.getElementById('searchMpesaForm'); // The search form itself

      if (extractedCodeInput && clearExtractedCodeButton) {
          clearExtractedCodeButton.addEventListener('click', function() {
              extractedCodeInput.value = '';
              extractedCodeInput.focus();
              // Redirect to clear GET parameters from URL
              window.location.href = BASE_URL_JS + 'admin/confirm_deposit_search.php';
          });
      }
      if (extractedCodeSearchForm && extractedCodeInput) {
         // Add live validation or pattern enforcement if desired
         extractedCodeInput.addEventListener('input', function(e) {
            const pattern = /^[A-Za-z0-9_]{10,40}$/; // Allow letters, numbers, underscore, length 10-40
            const inputField = e.target;

            if (inputField.value && !pattern.test(inputField.value)) {
                inputField.setCustomValidity("Enter valid M-Pesa code (e.g. RG8XXXXXXX) or Wallet Ref (WLTXXXXXXX).");
                inputField.classList.add('is-invalid'); // Bootstrap class for styling
            } else {
                inputField.setCustomValidity("");
                inputField.classList.remove('is-invalid');
            }
            // Note: reportValidity() is usually called on blur or submit to show message
         });

         extractedCodeSearchForm.addEventListener('submit', function(event) {
             extractedCodeInput.value = extractedCodeInput.value.toUpperCase(); // Convert to uppercase before submit
             const pattern = /^[A-Z0-9_]{10,40}$/; // Ensure it matches after uppercase
             if (!pattern.test(extractedCodeInput.value)) {
                  if(extractedCodeInput.reportValidity){ // Check if method exists
                     extractedCodeInput.reportValidity(); // Show native validation message
                  }
                 event.preventDefault(); // Stop submission
                 return false;
             }
         });
      }


    // ==========================================================================================
    // LIVE CHAT FUNCTIONALITY (USER & ADMIN)
    // ==========================================================================================
    const chatModalContainer = document.getElementById("chatModalContainer");
    const closeChatModalBtn = document.getElementById("closeChatModalBtn");
    const chatInitialView = document.getElementById("chatInitialView");
    const chatActiveView = document.getElementById("chatActiveView");
    const chatLog = document.getElementById("chatLog");
    const chatMessageInput = document.getElementById("chatMessageInput");
    const sendChatMessageBtn = document.getElementById("sendChatMessageBtn");
    const chatModalTitle = document.getElementById("chatModalTitle");
    const liveChatNotificationBadge = document.getElementById('liveChatNotificationBadge');


    let currentChatId = null;
    let lastMessageId = 0;
    let messagePollingInterval = null;
    const POLLING_INTERVAL_MS = 2500;
    let unreadMessageCount = 0;
    let isChatModalOpen = false;


    function buildInitialChatView() {
        if (!chatInitialView) return;
        chatInitialView.innerHTML = ''; // Clear previous content

        if (!LOGGED_IN_USER_ID_JS) {
            const loginPromptDiv = document.createElement('div');
            loginPromptDiv.id = 'chatLoginPromptView';
            loginPromptDiv.className = 'text-center p-3 d-flex flex-column justify-content-center align-items-center h-100';
            loginPromptDiv.innerHTML = `<p class="mb-2">Please <a href="${BASE_URL_JS}login.php?redirect=chat" class="login-prompt-link">login</a> to start a live chat.</p>`;
            chatInitialView.appendChild(loginPromptDiv);
            if (chatActiveView) chatActiveView.style.display = 'none';
            chatInitialView.style.display = 'flex';
        } else {
            // For logged-in users to start a new chat
            const startChatFormDiv = document.createElement('div');
            startChatFormDiv.id = 'chatInitiationView';
            startChatFormDiv.className = 'p-3 d-flex flex-column h-100'; // Ensure it fills height
            startChatFormDiv.innerHTML = `
                <p class="text-muted small mb-2 text-center">Type your message below to start a new chat with support.</p>
                <div class="chat-input-area mt-auto">
                    <input type="text" id="chatInitialMessage" class="chat-message-input-field" placeholder="Your first message...">
                    <button type="button" id="startChatBtnInternal" class="chat-send-btn"><i class="fas fa-paper-plane"></i></button>
                </div>
            `;
            chatInitialView.appendChild(startChatFormDiv);

            const initialMessageInput = document.getElementById('chatInitialMessage');
            const startChatBtnInternal = document.getElementById('startChatBtnInternal');

            if (startChatBtnInternal && initialMessageInput) {
                startChatBtnInternal.addEventListener('click', initiateChat);
                initialMessageInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        initiateChat();
                    }
                });
            }
            if (chatActiveView) chatActiveView.style.display = 'none';
            chatInitialView.style.display = 'flex';
        }
    }

    async function toggleChatModal(show) {
        if (!chatModalContainer) return;

        if (show) {
            isChatModalOpen = true;
            chatModalContainer.classList.add('show');
            if (chatModalTitle) chatModalTitle.textContent = "Live Support";

            if (liveChatNotificationBadge) {
                unreadMessageCount = 0;
                liveChatNotificationBadge.textContent = '0';
                liveChatNotificationBadge.style.display = 'none';
            }

            if (LOGGED_IN_USER_ID_JS) {
                if (chatInitialView) chatInitialView.style.display = 'none';
                if (chatActiveView) chatActiveView.style.display = 'none';
                try {
                    const existingSession = await fetchUserChatSession();
                    if (existingSession && existingSession.chat_id) {
                        currentChatId = existingSession.chat_id;
                        lastMessageId = 0;
                        if (chatLog) chatLog.innerHTML = '';
                        if (chatActiveView) chatActiveView.style.display = 'flex';
                        if (chatMessageInput) {
                            chatMessageInput.value = '';
                            chatMessageInput.focus();
                        }
                        startMessagePolling();
                    } else {
                        currentChatId = null;
                        lastMessageId = 0;
                        if (chatLog) chatLog.innerHTML = '';
                        buildInitialChatView();
                        const initialInput = document.getElementById('chatInitialMessage');
                        if (initialInput) initialInput.focus();
                        stopMessagePolling();
                    }
                } catch (error) {
                    console.error("Error in toggleChatModal when checking session:", error);
                    buildInitialChatView();
                    const initialInput = document.getElementById('chatInitialMessage');
                    if (initialInput) initialInput.focus();
                    stopMessagePolling();
                }
            } else {
                // Not logged in, show login prompt
                buildInitialChatView();
            }
        } else {
            isChatModalOpen = false;
            chatModalContainer.classList.remove('show');
            stopMessagePolling();
            // Optionally reset currentChatId if modal is closed, or keep it to resume
            // currentChatId = null; // Uncomment if you want a full reset on close
        }
    }


    if (liveChatBtnGlobal) {
        liveChatBtnGlobal.addEventListener('click', function() {
            const isModalCurrentlyShown = chatModalContainer && chatModalContainer.classList.contains('show');
            toggleChatModal(!isModalCurrentlyShown);
        });
    }

    if (closeChatModalBtn) {
        closeChatModalBtn.addEventListener('click', function() {
            toggleChatModal(false);
        });
    }

    // Make FAQ contact link also open chat
    const footerContactLink = document.getElementById("faqContactLink");
    if (footerContactLink) {
        footerContactLink.addEventListener('click', function(e) {
            e.preventDefault();
            toggleChatModal(true);
        });
    }


    async function fetchUserChatSession() {
        if (!LOGGED_IN_USER_ID_JS || !CSRF_TOKEN_JS) return Promise.resolve(null);
        const csrfParam = `csrf_token=${encodeURIComponent(CSRF_TOKEN_JS)}`;
        try {
            const response = await fetch(`${BASE_URL_JS}actions/chat_get_user_session.php?${csrfParam}`);
            if (!response.ok) {
                 console.error(`HTTP error! status: ${response.status} while fetching user chat session.`);
                 return null;
            }
            const data = await response.json();
            if (data.success && data.chat_id) {
                return data;
            }
            return null;
        } catch (error) {
            console.error("Error fetching user chat session:", error);
            return null;
        }
    }

    function addMessageToLog(messageData) {
        if (!chatLog) return;
        // Prevent duplicate rendering if message already exists
        if (messageData.messageId && document.querySelector(`.chat-message[data-message-id="${messageData.messageId}"]`)) {
            return; // Already added
        }

        const messageDiv = document.createElement('div');
        messageDiv.classList.add('chat-message', messageData.messageClass);
        if (messageData.messageId) messageDiv.dataset.messageId = messageData.messageId; // Use server ID if available

        // Add sender name only if it's not the current user and not a system message
        let senderDisplayName = messageData.senderName;
        if (senderDisplayName && messageData.messageClass === 'chat-message-other') {
            const senderSpan = document.createElement('span');
            senderSpan.classList.add('chat-message-sender');
            senderSpan.textContent = senderDisplayName; // e.g., "Sumo" or "Evermin FC Bot"
            messageDiv.appendChild(senderSpan);
        } else if (messageData.messageClass === 'chat-message-user' && senderDisplayName) {
            // For "You" scenario, senderDisplayName might be passed as "You"
            const senderSpan = document.createElement('span');
            senderSpan.classList.add('chat-message-sender');
            senderSpan.textContent = senderDisplayName;
            messageDiv.appendChild(senderSpan);
        }


        const textP = document.createElement('p');
        textP.classList.add('chat-message-text');
        textP.textContent = messageData.messageText;
        messageDiv.appendChild(textP);

        if (messageData.timestamp && messageData.messageClass !== 'chat-message-system') {
            const timeSpan = document.createElement('span');
            timeSpan.classList.add('chat-message-time');
            try {
                timeSpan.textContent = new Date(messageData.timestamp).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            } catch(e){
                console.warn("Invalid timestamp for message:", messageData.timestamp);
                timeSpan.textContent = "Invalid time";
            }
            messageDiv.appendChild(timeSpan);
        }
        chatLog.appendChild(messageDiv);
        chatLog.scrollTop = chatLog.scrollHeight; // Auto-scroll to bottom
    }


    function resetChatStateForNewSession() {
        currentChatId = null;
        lastMessageId = 0;
        stopMessagePolling();
        if (chatLog) chatLog.innerHTML = '';
        // Rebuild initial view for new chat
        buildInitialChatView();
        const initialInput = document.getElementById('chatInitialMessage');
        if (initialInput) initialInput.focus();
    }

    async function initiateChat() {
        if (!LOGGED_IN_USER_ID_JS) return; // Should not happen if UI is correct

        const initialMessageInput = document.getElementById('chatInitialMessage');
        if (!initialMessageInput) return;

        const initialMessage = initialMessageInput.value.trim();
        if (!initialMessage) {
            showCustomMessage("Please type a message to start.", "warning", 3000);
            initialMessageInput.focus();
            return;
        }
        const payload = new URLSearchParams();
        if (CSRF_TOKEN_JS) payload.append('csrf_token', CSRF_TOKEN_JS);
        payload.append('message', initialMessage);

        try {
            const response = await fetch(BASE_URL_JS + 'actions/chat_initiate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: payload
            });
            if (!response.ok) throw new Error(`HTTP error ${response.status} from chat_initiate.php`);
            const data = await response.json();

            if (data.success && data.chat_id) {
                currentChatId = data.chat_id;
                if (chatInitialView) chatInitialView.style.display = 'none';
                if (chatActiveView) chatActiveView.style.display = 'flex';
                if (chatLog) chatLog.innerHTML = ''; // Clear log for new/resumed session
                lastMessageId = 0; // Fetch all messages for this new/resumed session

                if (chatMessageInput) {
                    chatMessageInput.value = '';
                    chatMessageInput.focus();
                }
                startMessagePolling();
            } else if (data.existing && data.chat_id) { // Server found an existing session
                 currentChatId = data.chat_id;
                 if (chatInitialView) chatInitialView.style.display = 'none';
                 if (chatActiveView) chatActiveView.style.display = 'flex';
                 if (chatLog) chatLog.innerHTML = '';
                 lastMessageId = 0;
                 if (chatMessageInput) {
                    chatMessageInput.value = '';
                    chatMessageInput.focus();
                }
                 startMessagePolling(); // Start polling for the existing chat
            }else {
                showCustomMessage(data.message || "Could not start chat. Please try again.", "error");
            }
        } catch (error) {
            console.error("Error initiating chat JS:", error);
            showCustomMessage("Error starting chat connection. Please check your internet and try again.", "error");
        }
    }

    async function sendMessage() {
        if (!chatMessageInput || !currentChatId) return;
        const messageText = chatMessageInput.value.trim();
        if (!messageText) return;

        const optimisticMessageId = `temp-${Date.now()}`;
        addMessageToLog({
            messageClass: 'chat-message-user',
            messageText: messageText,
            timestamp: new Date().toISOString(),
            senderName: "You", // User sees their own messages as "You"
            messageId: optimisticMessageId
        });
        chatMessageInput.value = ''; // Clear input after sending

        const payload = new URLSearchParams();
        if (CSRF_TOKEN_JS) payload.append('csrf_token', CSRF_TOKEN_JS);
        payload.append('chat_id', currentChatId);
        payload.append('message', messageText);
        payload.append('sender_type', 'user'); // Always 'user' from this interface

        try {
            const response = await fetch(BASE_URL_JS + 'actions/chat_send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: payload
            });
            if (!response.ok) throw new Error(`HTTP error ${response.status} from chat_send_message.php`);
            const data = await response.json();

            if (data.success) {
                // Replace optimistic message ID with server ID if available
                if (data.message_id) {
                    const tempMsgEl = document.querySelector(`.chat-message[data-message-id="${optimisticMessageId}"]`);
                    if (tempMsgEl) tempMsgEl.dataset.messageId = data.message_id; // Update with actual ID
                    if (data.message_id > lastMessageId) lastMessageId = data.message_id;
                }
                // No special action needed, message already displayed optimistically
            } else {
                showCustomMessage(data.message || "Could not send message.", "error");
                // Optionally mark optimistic message as failed
                const tempMsgEl = document.querySelector(`.chat-message[data-message-id="${optimisticMessageId}"]`);
                if (tempMsgEl) tempMsgEl.style.opacity = '0.5'; // Visual cue for failed message
            }
        } catch (error) {
            console.error("Error sending message JS:", error);
            showCustomMessage("Error sending message. Please check connection.", "error");
             const tempMsgEl = document.querySelector(`.chat-message[data-message-id="${optimisticMessageId}"]`);
             if (tempMsgEl) tempMsgEl.style.opacity = '0.5';
        }
    }

    if (sendChatMessageBtn && chatMessageInput) {
        sendChatMessageBtn.addEventListener('click', sendMessage);
        chatMessageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) { // Prevent sending on Shift+Enter for potential multi-line (though it's input type=text now)
                e.preventDefault();
                sendMessage();
            }
        });
    }

    async function fetchNewMessages() {
        if (!currentChatId) {
            stopMessagePolling(); // Should not happen if polling is active
            return;
        }
        const csrfParam = CSRF_TOKEN_JS ? `&csrf_token=${encodeURIComponent(CSRF_TOKEN_JS)}` : '';
        try {
            const response = await fetch(`${BASE_URL_JS}actions/chat_get_messages.php?chat_id=${currentChatId}&last_message_id=${lastMessageId}${csrfParam}`);
            if (!response.ok) throw new Error(`HTTP error ${response.status} from chat_get_messages.php`);
            const data = await response.json();
            console.log('User: Fetched messages data:', data.messages); // DEBUG

            if (data.success && data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    let messageClassToAdd;
                    let finalSenderNameToDisplay = null;

                    if (msg.sender_type === 'user') {
                        // Compare msg.sender_id (string from DB) with LOGGED_IN_USER_ID_JS (number)
                        messageClassToAdd = (msg.sender_id && msg.sender_id.toString() === LOGGED_IN_USER_ID_JS.toString()) ? 'chat-message-user' : 'chat-message-other';
                        if (messageClassToAdd === 'chat-message-user') {
                            finalSenderNameToDisplay = "You"; // Current user sees their messages as from "You"
                        } else {
                            finalSenderNameToDisplay = msg.sender_display_name; // Should be user's email for OTHER user (not possible in 1-1 user-admin chat)
                        }
                    } else if (msg.sender_type === 'admin') {
                        messageClassToAdd = 'chat-message-other'; // Admin messages are always 'other' for the user
                        finalSenderNameToDisplay = (msg.sender_id === "0") ? BOT_DISPLAY_NAME_JS : ADMIN_DISPLAY_NAME_JS; // "Sumo" or "Evermin FC Bot"
                    } else { // System messages if any (though not explicitly implemented)
                        messageClassToAdd = 'chat-message-system';
                        finalSenderNameToDisplay = msg.sender_display_name || 'System';
                    }

                     addMessageToLog({
                        messageClass: messageClassToAdd,
                        messageText: msg.message_text,
                        timestamp: msg.timestamp,
                        senderName: finalSenderNameToDisplay,
                        messageId: msg.id // Use server ID
                    });

                    if (!isChatModalOpen && msg.sender_type === 'admin') { // New message from admin while modal is closed
                        unreadMessageCount++;
                    }
                });
                if (data.messages.length > 0) {
                    lastMessageId = data.messages[data.messages.length - 1].id;
                }

                // Update notification badge
                if (liveChatNotificationBadge) {
                    if (unreadMessageCount > 0 && !isChatModalOpen) {
                        liveChatNotificationBadge.textContent = unreadMessageCount.toString();
                        liveChatNotificationBadge.style.display = 'inline-block'; // Show badge
                    } else {
                        liveChatNotificationBadge.style.display = 'none'; // Hide badge
                    }
                }

            } else if (!data.success && data.chat_closed) {
                showCustomMessage("This chat session has been closed by an administrator.", "info", 4000);
                resetChatStateForNewSession(); // Prepare for a new chat
                toggleChatModal(false); // Close the modal
            } else if (!data.success && data.message && data.message.toLowerCase().includes("not found")) {
                // Chat not found, could mean it was deleted or ID is wrong
                 console.warn("User: chat_get_messages.php reported chat not found for ID:", currentChatId);
                 resetChatStateForNewSession(); // Reset to allow starting a new chat
            }
        } catch (error) {
            console.error("Error polling messages (user):", error);
            // Could add a small, non-intrusive error indicator in chat window
        }
    }


    function startMessagePolling() {
        stopMessagePolling(); // Clear any existing interval
        if (currentChatId) {
            fetchNewMessages(); // Fetch immediately
            messagePollingInterval = setInterval(fetchNewMessages, POLLING_INTERVAL_MS);
        }
    }

    function stopMessagePolling() {
        if (messagePollingInterval) {
            clearInterval(messagePollingInterval);
            messagePollingInterval = null;
        }
    }

    // --- Admin Chat Dashboard JS ---
    // This section will only run if IS_ADMIN_JS is true and on the admin dashboard page
    if (IS_ADMIN_JS && document.querySelector('.admin-chat-dashboard')) {
        const waitingChatsListElAdmin = document.getElementById('waitingChatsList');
        const adminMyActiveChatsListEl = document.getElementById('adminMyActiveChatsList');
        const adminChatInterfaceEl = document.getElementById('adminChatInterface');
        const adminCurrentChatLogEl = document.getElementById('adminCurrentChatLog');
        const adminCurrentChatUserIdentifierEl = document.getElementById('adminCurrentChatUserIdentifier');
        const adminMessageInputEl = document.getElementById('adminMessageInputDashboard');
        const adminSendMessageBtnEl = document.getElementById('adminSendMessageBtnDashboard');
        const adminNoChatSelectedMessageEl = document.getElementById('adminNoChatSelectedMessage');
        const adminWaitingChatsCountBadgeEl = document.getElementById('adminWaitingChatsCountBadge');
        const adminMyActiveChatsCountBadgeEl = document.getElementById('adminMyActiveChatsCountBadge');
        const sidebarWaitingChatsBadgeEl = document.getElementById('waitingChatsBadge'); // In sidebar header
        const adminCloseCurrentChatInterfaceBtn = document.getElementById('adminCloseCurrentChatInterfaceBtn');


        let adminCurrentChatId = null;
        let adminLastMessageId = 0;
        let adminChatPollingInterval = null;
        let adminListPollingInterval = null;
        const ADMIN_POLLING_INTERVAL_MS_CHAT = POLLING_INTERVAL_MS; // Can be same or different
        const ADMIN_LIST_REFRESH_INTERVAL_MS = 5000; // Refresh lists every 5s

        function addMessageToLogAdminSide(messageData) {
            if (!adminCurrentChatLogEl) return;
            // Prevent duplicate rendering
            if (messageData.messageId && document.querySelector(`.chat-message[data-message-id="admin-${messageData.messageId}"]`)) {
                return;
            }

            const messageDiv = document.createElement('div');
            messageDiv.classList.add('chat-message', messageData.messageClass);
            if (messageData.messageId) messageDiv.dataset.messageId = `admin-${messageData.messageId}`; // Prefix to avoid ID clashes if admin ever chats with self (unlikely)

            // Add sender name based on who is viewing
            let senderDisplayName = messageData.senderName;
            if (senderDisplayName) { // Only add if senderName is provided (e.g., not for "You")
                const senderSpan = document.createElement('span');
                senderSpan.classList.add('chat-message-sender');
                senderSpan.textContent = senderDisplayName;
                messageDiv.appendChild(senderSpan);
            }

            const textP = document.createElement('p');
            textP.classList.add('chat-message-text');
            textP.textContent = messageData.messageText;
            messageDiv.appendChild(textP);

            if (messageData.timestamp && messageData.messageClass !== 'chat-message-system') {
                const timeSpan = document.createElement('span');
                timeSpan.classList.add('chat-message-time');
                 try {
                    timeSpan.textContent = new Date(messageData.timestamp).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                } catch(e){ timeSpan.textContent = "Invalid time"; }
                messageDiv.appendChild(timeSpan);
            }
            adminCurrentChatLogEl.appendChild(messageDiv);
            adminCurrentChatLogEl.scrollTop = adminCurrentChatLogEl.scrollHeight;
        }

        async function fetchAdminChatMessages() {
            if (!adminCurrentChatId || !adminChatInterfaceEl || adminChatInterfaceEl.style.display === 'none') {
                stopAdminChatPolling(); // Stop if no active chat selected
                return;
            }
            const csrfParam = CSRF_TOKEN_JS ? `&csrf_token=${encodeURIComponent(CSRF_TOKEN_JS)}` : '';
            try {
                const response = await fetch(`${BASE_URL_JS}actions/chat_get_messages.php?chat_id=${adminCurrentChatId}&last_message_id=${adminLastMessageId}${csrfParam}`);
                if (!response.ok) throw new Error(`HTTP error ${response.status} from chat_get_messages.php (admin poll)`);
                const data = await response.json();
                console.log(`Admin: Fetched messages for chat ${adminCurrentChatId}:`, data.messages); // DEBUG


                if (data.success && data.messages && data.messages.length > 0) {
                    data.messages.forEach(msg => {
                        let messageClassToAddForAdmin;
                        let finalSenderNameToDisplayForAdmin = null;

                        if (msg.sender_type === 'admin') {
                            // Admin sees their own messages as 'user' (right-aligned)
                            messageClassToAddForAdmin = (msg.sender_id && msg.sender_id.toString() === LOGGED_IN_USER_ID_JS.toString()) ? 'chat-message-user' : 'chat-message-other';
                            if (messageClassToAddForAdmin === 'chat-message-user') {
                                finalSenderNameToDisplayForAdmin = "You";
                            } else {
                                // Another admin's message, or system bot message from admin side
                                finalSenderNameToDisplayForAdmin = (msg.sender_id === "0") ? BOT_DISPLAY_NAME_JS : (msg.sender_display_name || ADMIN_DISPLAY_NAME_JS);
                            }
                        } else if (msg.sender_type === 'user') {
                            messageClassToAddForAdmin = 'chat-message-other'; // User messages are 'other' for admin
                            finalSenderNameToDisplayForAdmin = msg.sender_display_name || `User (${msg.sender_id})`;
                        } else { // System messages (e.g., "Sumo has joined")
                            messageClassToAddForAdmin = 'chat-message-system';
                            finalSenderNameToDisplayForAdmin = msg.sender_display_name || 'System'; // Should be styled differently
                        }

                        addMessageToLogAdminSide({
                            messageClass: messageClassToAddForAdmin,
                            messageText: msg.message_text,
                            timestamp: msg.timestamp,
                            senderName: finalSenderNameToDisplayForAdmin,
                            messageId: msg.id
                        });
                    });
                    if (data.messages.length > 0) {
                        adminLastMessageId = data.messages[data.messages.length - 1].id;
                    }
                } else if (!data.success && data.chat_closed) {
                    showCustomMessage(`Chat #${adminCurrentChatId} was closed by the user or another process.`, "info");
                    resetAdminChatInterface(); // Clear the interface
                } else if (!data.success && data.message && data.message.toLowerCase().includes("not found")) {
                    showCustomMessage(`Chat #${adminCurrentChatId} no longer exists.`, "warning");
                    resetAdminChatInterface();
                }
            } catch (error) {
                console.error(`Error polling messages for admin chat ${adminCurrentChatId}:`, error);
            }
        }

        function startAdminChatPolling() {
            stopAdminChatPolling();
            if (adminCurrentChatId) {
                fetchAdminChatMessages(); // Fetch immediately
                adminChatPollingInterval = setInterval(fetchAdminChatMessages, ADMIN_POLLING_INTERVAL_MS_CHAT);
            }
        }

        function stopAdminChatPolling() {
            if (adminChatPollingInterval) {
                clearInterval(adminChatPollingInterval);
                adminChatPollingInterval = null;
            }
        }

        async function fetchWaitingChatCountAndUpdateBadgeAdmin() {
            if (!sidebarWaitingChatsBadgeEl && !adminWaitingChatsCountBadgeEl) return;
            const csrfParam = CSRF_TOKEN_JS ? `csrf_token=${encodeURIComponent(CSRF_TOKEN_JS)}` : '';
            try {
                const response = await fetch(BASE_URL_JS + 'actions/admin_get_waiting_chat_count.php?' + csrfParam);
                if (!response.ok) throw new Error(`HTTP error ${response.status}`);
                const data = await response.json();
                if (data.success) {
                    const count = data.count || 0;
                    if (sidebarWaitingChatsBadgeEl) {
                        sidebarWaitingChatsBadgeEl.textContent = count;
                        sidebarWaitingChatsBadgeEl.style.display = count > 0 ? 'inline-block' : 'none';
                    }
                    if (adminWaitingChatsCountBadgeEl) adminWaitingChatsCountBadgeEl.textContent = count;
                }
            } catch (error) {
                console.error("Error fetching waiting chat count for admin:", error);
            }
        }

        async function fetchWaitingChatsListAdmin() {
            if (!waitingChatsListElAdmin) return;
            const csrfParam = CSRF_TOKEN_JS ? `csrf_token=${encodeURIComponent(CSRF_TOKEN_JS)}` : '';
            try {
                const response = await fetch(BASE_URL_JS + 'actions/admin_get_waiting_chat_list.php?' + csrfParam);
                if (!response.ok) throw new Error(`HTTP error ${response.status}`);
                const data = await response.json();
                waitingChatsListElAdmin.innerHTML = ''; // Clear current list
                if (data.success && data.chats && data.chats.length > 0) {
                    data.chats.forEach(chat => {
                        const li = document.createElement('li');
                        li.className = 'list-group-item d-flex justify-content-between align-items-center chat-list-item';
                        li.innerHTML = `
                            <div class="chat-item-main">
                                <strong>${chat.user_identifier_display || 'User ' + chat.user_identifier}</strong>
                                <small class="text-muted chat-preview-message">${chat.first_message_preview || 'No preview'}</small>
                                <small class="text-muted d-block">${new Date(chat.created_at).toLocaleString()}</small>
                            </div>
                            <div class="chat-item-actions">
                                <button class="btn btn-sm btn-outline-primary pickup-chat-btn" data-chat-id="${chat.id}" data-user-display="${chat.user_identifier_display || 'User ' + chat.user_identifier}"><i class="fas fa-hand-paper mr-1"></i>Pick Up</button>
                            </div>`;
                        waitingChatsListElAdmin.appendChild(li);
                    });
                } else {
                    waitingChatsListElAdmin.innerHTML = '<li class="list-group-item text-muted">No chats currently waiting.</li>';
                }
            } catch (error) {
                console.error("Error fetching waiting chats for admin:", error);
                if (waitingChatsListElAdmin) waitingChatsListElAdmin.innerHTML = '<li class="list-group-item text-danger">Error loading waiting chats.</li>';
            }
        }

        async function fetchAdminActiveChatsList() {
            if (!adminMyActiveChatsListEl) return;
            const csrfParam = CSRF_TOKEN_JS ? `csrf_token=${encodeURIComponent(CSRF_TOKEN_JS)}` : '';
            try {
                const response = await fetch(BASE_URL_JS + 'actions/admin_get_my_active_chats.php?' + csrfParam);
                if (!response.ok) throw new Error(`HTTP error ${response.status}`);
                const data = await response.json();
                adminMyActiveChatsListEl.innerHTML = '';
                let activeCount = 0;
                if (data.success && data.chats && data.chats.length > 0) {
                    activeCount = data.chats.length;
                    data.chats.forEach(chat => {
                        const li = document.createElement('li');
                        li.className = 'list-group-item d-flex justify-content-between align-items-center chat-list-item';
                        if (adminCurrentChatId && chat.id.toString() === adminCurrentChatId.toString()) {
                            li.classList.add('active-chat-item');
                        }
                        li.innerHTML = `
                            <div class="chat-item-main">
                                <strong>${chat.user_identifier_display || 'User ' + chat.user_identifier}</strong>
                                <small class="text-muted chat-preview-message">${chat.last_message_preview || 'No messages'}</small>
                                <small class="text-muted d-block">Updated: ${new Date(chat.updated_at || chat.last_admin_activity || chat.last_user_activity || chat.created_at).toLocaleString()}</small>
                            </div>
                            <div class="chat-item-actions">
                                <button class="btn btn-sm btn-outline-info reopen-chat-btn" data-chat-id="${chat.id}" data-user-display="${chat.user_identifier_display || 'User ' + chat.user_identifier}"><i class="fas fa-external-link-alt mr-1"></i>Re-Open</button>
                                <button class="btn btn-sm btn-outline-danger ml-1 admin-close-chat-list-btn" data-chat-id="${chat.id}" data-user-display="${chat.user_identifier_display || 'User ' + chat.user_identifier}"><i class="fas fa-times-circle mr-1"></i>Close</button>
                            </div>`;
                        adminMyActiveChatsListEl.appendChild(li);
                    });
                } else {
                    adminMyActiveChatsListEl.innerHTML = '<li class="list-group-item text-muted">You have no active chats assigned.</li>';
                }
                if (adminMyActiveChatsCountBadgeEl) adminMyActiveChatsCountBadgeEl.textContent = activeCount;
            } catch (error) {
                console.error("Error fetching admin's active chats:", error);
                if (adminMyActiveChatsListEl) adminMyActiveChatsListEl.innerHTML = '<li class="list-group-item text-danger">Error loading your active chats.</li>';
            }
        }


        async function pickupChatAdmin(chatId, userDisplayIdentifier) {
            const payload = new URLSearchParams();
            if (CSRF_TOKEN_JS) payload.append('csrf_token', CSRF_TOKEN_JS);
            payload.append('chat_id', chatId);

            try {
                const response = await fetch(BASE_URL_JS + 'actions/admin_pickup_chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: payload
                });
                if (!response.ok) throw new Error(`HTTP error ${response.status} from admin_pickup_chat.php`);
                const data = await response.json();

                if (data.success) {
                    adminCurrentChatId = chatId;
                    adminLastMessageId = 0; // Fetch all messages for this chat
                    if (adminCurrentChatLogEl) adminCurrentChatLogEl.innerHTML = ''; // Clear log
                    if (adminCurrentChatUserIdentifierEl) adminCurrentChatUserIdentifierEl.textContent = data.user_identifier_display || userDisplayIdentifier;
                    if (adminChatInterfaceEl) adminChatInterfaceEl.style.display = 'flex';
                    if (adminNoChatSelectedMessageEl) adminNoChatSelectedMessageEl.style.display = 'none';
                    if (adminMessageInputEl) adminMessageInputEl.focus();

                    startAdminChatPolling(); // Start polling for this chat
                    fetchWaitingChatsListAdmin(); // Refresh waiting list (picked chat should be gone)
                    fetchAdminActiveChatsList();  // Refresh active list (picked chat should appear here)
                    fetchWaitingChatCountAndUpdateBadgeAdmin(); // Update badge

                    // Highlight the picked chat in "My Active Chats" list
                    document.querySelectorAll('#adminMyActiveChatsList .chat-list-item').forEach(item => {
                        if(item.querySelector(`.reopen-chat-btn[data-chat-id="${chatId}"]`)){
                            item.classList.add('active-chat-item');
                        } else {
                            item.classList.remove('active-chat-item');
                        }
                    });

                } else {
                    showCustomMessage(data.message || "Could not pick up chat.", "error");
                    fetchWaitingChatsListAdmin(); // Refresh list in case of failure
                }
            } catch (error) {
                console.error("Error picking up chat JS:", error);
                showCustomMessage("Error picking up chat. Connection issue or server error.", "error");
            }
        }

        async function adminSendMessageDashboardInternal() {
            if (!adminMessageInputEl || !adminCurrentChatId) return;
            const messageText = adminMessageInputEl.value.trim();
            if (!messageText) return;

            const optimisticAdminMsgId = `admin-temp-${Date.now()}`;
             addMessageToLogAdminSide({
                messageClass: 'chat-message-user', // Admin's own message shown as 'user' in their view
                messageText: messageText,
                timestamp: new Date().toISOString(),
                senderName: "You",
                messageId: optimisticAdminMsgId
            });
            adminMessageInputEl.value = ''; // Clear input

            const payload = new URLSearchParams();
            if (CSRF_TOKEN_JS) payload.append('csrf_token', CSRF_TOKEN_JS);
            payload.append('chat_id', adminCurrentChatId);
            payload.append('message', messageText);
            payload.append('sender_type', 'admin'); // Sender is admin

            try {
                const response = await fetch(BASE_URL_JS + 'actions/chat_send_message.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: payload
                });
                if (!response.ok) throw new Error(`HTTP error ${response.status} from chat_send_message.php (admin send)`);
                const data = await response.json();
                if (data.success) {
                    if (data.message_id) {
                        const tempMsgEl = document.querySelector(`.chat-message[data-message-id="${optimisticAdminMsgId}"]`);
                        if (tempMsgEl) tempMsgEl.dataset.messageId = `admin-${data.message_id}`;
                        if (data.message_id > adminLastMessageId) adminLastMessageId = data.message_id;
                    }
                } else {
                    showCustomMessage(data.message || "Could not send message.", "error");
                    const tempMsgEl = document.querySelector(`.chat-message[data-message-id="${optimisticAdminMsgId}"]`);
                    if (tempMsgEl) tempMsgEl.style.opacity = '0.5';
                }
            } catch (error) {
                console.error("Error sending admin message JS:", error);
                showCustomMessage("Error sending message. Connection issue.", "error");
                const tempMsgEl = document.querySelector(`.chat-message[data-message-id="${optimisticAdminMsgId}"]`);
                if (tempMsgEl) tempMsgEl.style.opacity = '0.5';
            }
        }

        function resetAdminChatInterface() {
            stopAdminChatPolling();
            adminCurrentChatId = null;
            adminLastMessageId = 0;
            if (adminChatInterfaceEl) adminChatInterfaceEl.style.display = 'none';
            if (adminNoChatSelectedMessageEl) adminNoChatSelectedMessageEl.style.display = 'flex'; // Show placeholder
            if (adminCurrentChatLogEl) adminCurrentChatLogEl.innerHTML = '';
            if (adminCurrentChatUserIdentifierEl) adminCurrentChatUserIdentifierEl.textContent = '';
            if (adminMessageInputEl) adminMessageInputEl.value = '';
            // Remove active highlight from any chat in "My Active Chats"
            document.querySelectorAll('#adminMyActiveChatsList .chat-list-item.active-chat-item').forEach(item => item.classList.remove('active-chat-item'));

            // Refresh lists as the state might have changed
            fetchWaitingChatsListAdmin();
            fetchAdminActiveChatsList();
            fetchWaitingChatCountAndUpdateBadgeAdmin();
        }

        async function adminCloseChatFromList(chatId, userDisplay) {
            if (!chatId) return;
            if (!confirm(`Are you sure you want to close and delete chat #${chatId} with ${userDisplay || 'user'}? This action cannot be undone.`)) return;

            const payload = new URLSearchParams();
            if (CSRF_TOKEN_JS) payload.append('csrf_token', CSRF_TOKEN_JS);
            payload.append('chat_id', chatId);
            // 'closed_by' role might be useful on backend if logic differs, but not strictly needed for deletion
            // payload.append('closed_by_role', 'admin');

            try {
                const response = await fetch(BASE_URL_JS + 'actions/chat_close.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: payload
                });
                if (!response.ok) throw new Error(`HTTP error ${response.status} from chat_close.php (admin close)`);
                const data = await response.json();
                if (data.success) {
                    showCustomMessage(`Chat #${chatId} closed and deleted.`, "success");
                    if (adminCurrentChatId && adminCurrentChatId.toString() === chatId.toString()) {
                        resetAdminChatInterface(); // If current chat was closed, reset the view
                    } else {
                        // If a different chat was closed, just refresh the lists
                        fetchAdminActiveChatsList();
                    }
                     fetchWaitingChatCountAndUpdateBadgeAdmin(); // Count might have changed if a waiting chat was somehow closed (less likely scenario)
                } else {
                    showCustomMessage(data.message || "Could not close chat.", "error");
                }
            } catch (error) {
                console.error("Error closing chat from admin dashboard JS:", error);
                showCustomMessage("Error closing chat. Connection issue.", "error");
            }
        }

        // Event delegation for dynamically added list items
        const adminDashboardContainer = document.querySelector('.admin-chat-dashboard');
        if(adminDashboardContainer){
            adminDashboardContainer.addEventListener('click', function(e) {
                const pickupButton = e.target.closest('.pickup-chat-btn');
                const reopenButton = e.target.closest('.reopen-chat-btn');
                const closeListButton = e.target.closest('.admin-close-chat-list-btn');

                if (pickupButton) {
                    e.preventDefault();
                    pickupChatAdmin(pickupButton.dataset.chatId, pickupButton.dataset.userDisplay);
                } else if (reopenButton) {
                    e.preventDefault();
                    const chatIdToReopen = reopenButton.dataset.chatId;
                    const userDisplayToReopen = reopenButton.dataset.userDisplay;

                    // Highlight the re-opened chat
                    document.querySelectorAll('#adminMyActiveChatsList .chat-list-item.active-chat-item').forEach(item => item.classList.remove('active-chat-item'));
                    reopenButton.closest('.chat-list-item').classList.add('active-chat-item');


                    adminCurrentChatId = chatIdToReopen;
                    adminLastMessageId = 0; // Fetch full history
                    if (adminCurrentChatLogEl) adminCurrentChatLogEl.innerHTML = '';
                    if (adminCurrentChatUserIdentifierEl) adminCurrentChatUserIdentifierEl.textContent = userDisplayToReopen;
                    if (adminChatInterfaceEl) adminChatInterfaceEl.style.display = 'flex';
                    if (adminNoChatSelectedMessageEl) adminNoChatSelectedMessageEl.style.display = 'none';
                    if (adminMessageInputEl) adminMessageInputEl.focus();
                    startAdminChatPolling();
                } else if (closeListButton) {
                    e.preventDefault();
                    adminCloseChatFromList(closeListButton.dataset.chatId, closeListButton.dataset.userDisplay);
                }
            });
        }


        if (adminSendMessageBtnEl && adminMessageInputEl) {
            adminSendMessageBtnEl.addEventListener('click', adminSendMessageDashboardInternal);
            adminMessageInputEl.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    adminSendMessageDashboardInternal();
                }
            });
        }

        if (adminCloseCurrentChatInterfaceBtn) {
            adminCloseCurrentChatInterfaceBtn.addEventListener('click', function() {
                // This button provides a way to "deselect" the current chat
                resetAdminChatInterface(); // This will hide the chat interface and stop polling
            });
        }

        // Initial fetch and start polling for lists
        fetchWaitingChatsListAdmin();
        fetchAdminActiveChatsList();
        fetchWaitingChatCountAndUpdateBadgeAdmin(); // Initial badge update

        if (adminListPollingInterval) clearInterval(adminListPollingInterval);
        adminListPollingInterval = setInterval(() => {
            fetchWaitingChatCountAndUpdateBadgeAdmin();
            // Only refresh lists if admin is not actively chatting or if lists are expected to change
            // For simplicity, we refresh if no chat is active, or just the waiting list if a chat is active.
            if (!adminCurrentChatId || (adminChatInterfaceEl && adminChatInterfaceEl.style.display === 'none')) {
                 fetchWaitingChatsListAdmin(); // If no chat is active, refresh waiting
                 fetchAdminActiveChatsList();  // and active
            } else {
                 fetchWaitingChatsListAdmin(); // If chat is active, still refresh waiting
                 // Don't refresh "My Active Chats" as frequently if one is open to avoid UI flicker on that list
            }
        }, ADMIN_LIST_REFRESH_INTERVAL_MS);
    } // End IS_ADMIN_JS && admin-chat-dashboard check

}); // End DOMContentLoaded