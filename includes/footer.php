<?php
// Determine if the current page uses a sidebar
$is_homepage_footer = (basename($_SERVER['PHP_SELF']) == 'index.php');
$is_auth_page_footer = in_array(basename($_SERVER['PHP_SELF']), ['login.php', 'signup.php']);
$has_sidebar_footer = !$is_homepage_footer && !$is_auth_page_footer && is_logged_in();

$kenya_mpesa_number_footer = defined('MPESA_NUMBER_KE') ? MPESA_NUMBER_KE : '254700000000';

$whatsapp_display_number_footer = defined('CONTACT_WHATSAPP_NUMBER_DISPLAY') ? CONTACT_WHATSAPP_NUMBER_DISPLAY : '+254712345678'; // Fallback for display
$whatsapp_link_number_for_wa_me = defined('CONTACT_WHATSAPP_LINK_NUMBER') ? CONTACT_WHATSAPP_LINK_NUMBER : '254712345678';


?>
        <?php if ($has_sidebar_footer): ?>
            </div> <!-- Close main-content -->
        </div><!-- Close main-wrapper -->
        <?php else: ?>
             </main> <!-- Close main tag for pages without sidebar -->
        <?php endif; ?>


    <footer class="site-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-columns">
                    <div class="footer-column footer-branding-col">
                         <div class="footer-branding">
                             <a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>index.php" class="footer-logo-link">
                                <span class="logo-e-container"><span class="logo-e-circle">E</span></span>
                                <span class="footer-app-name"><?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                             <p class="footer-tagline">Rent Bitcoin mining power, refer friends, and earn passive income with <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>.</p>
                         </div>
                    </div>
                    <div class="footer-column footer-links-col">
                        <h4>Quick Links</h4>
                        <ul>
                            <li><a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>index.php">Home</a></li>
                            <li><a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>tickets.php">Mining Plans</a></li>
                            <li><a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>signup.php">Register</a></li>
                            <li><a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>login.php">Login</a></li>
                        </ul>
                    </div>
                    <div class="footer-column footer-about-col">
                        <h4>About</h4>
                        <ul>
                            <li><a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>policies.php">Site Policies</a></li>
                             <li><a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>faq.php">FAQ</a></li>
                            <li><a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>referrals.php">Referral Program</a></li>
                        </ul>
                    </div>
                    <div class="footer-column footer-contact-col">
                        <h4>Contact</h4>
                        <p><i class="fas fa-envelope"></i> info@<?php echo strtolower(str_replace(' ', '', htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'))); ?>.com</p>
                        <p><i class="fab fa-whatsapp"></i> <?php echo htmlspecialchars($whatsapp_display_number_footer, ENT_QUOTES, 'UTF-8'); ?> </p>
                    </div>
                </div>
                <div class="footer-social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i> Facebook</a> &middot;
                    <a href="#"><i class="fab fa-twitter"></i> Twitter</a> &middot;
                    <a href="#"><i class="fab fa-instagram"></i> Instagram</a>
                </div>
                <p class="footer-copyright">&copy; <?php echo date("Y"); ?> <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <button id="scrollToTopBtn" title="Go to top"><i class="fas fa-arrow-up"></i></button>

    <!-- Live Chat Button -->
     <button id="liveChatBtn" title="Live Chat">
        <i class="fas fa-comments"></i>
        <span id="liveChatNotificationBadge" class="badge badge-danger badge-notification" style="display:none;">0</span>
    </button>

    <!-- Live Chat Modal Structure -->
    <div id="chatModalContainer" class="chat-modal-container">
        <div class="chat-modal-header">
            <h5 id="chatModalTitle">Live Support</h5>
            <button type="button" id="closeChatModalBtn" class="chat-modal-close-btn" aria-label="Close Chat">&times;</button>
        </div>
        <div class="chat-modal-body">
             <div id="chatInitialView" style="display: flex; flex-direction: column; justify-content: center; align-items: center; height: 100%;">
                <!-- Content built by JS: Login prompt or start chat form -->
            </div>
            <div id="chatActiveView" style="display: none;"> <!-- This parent also needs flex for inner structure -->
                <div class="chat-log-container" id="chatLog">
                    <!-- Messages will be appended here -->
                </div>
                <div class="chat-input-area">
                    <input type="text" id="chatMessageInput" class="chat-message-input-field" placeholder="Type your message..." />
                    <button type="button" id="sendChatMessageBtn" class="chat-send-btn">Send</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Unified Withdrawal Modal -->
    <div class="modal fade" id="withdrawModal" tabindex="-1" role="dialog" aria-labelledby="withdrawModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
      <div class="modal-dialog" role="document">
        <form action="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/request_withdrawal_action.php" method="POST" id="withdrawalForm">
          <?php generate_csrf_token_field(); ?>
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="withdrawModalLabel">Withdraw Funds</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <p>Total Available for New Withdrawal: <strong>Ksh <span id="modalAvailableWithdrawal">0.00</span></strong></p>
              <p><small>(Net Spendable Commission: Ksh <span id="modalAvailableComm">0.00</span> + Net Mining Profit: Ksh <span id="modalAvailableProfit">0.00</span>)</small></p>
              <hr>
              <div class="form-group">
                <label for="withdrawal_amount">Amount to Withdraw (Ksh)</label>
                <input type="number" class="form-control" id="withdrawal_amount" name="withdrawal_amount"
                       step="0.01" min="<?php echo htmlspecialchars(MIN_WITHDRAWAL_AMOUNT, ENT_QUOTES, 'UTF-8'); ?>" max="0.00"
                       placeholder="Min <?php echo htmlspecialchars(MIN_WITHDRAWAL_AMOUNT, ENT_QUOTES, 'UTF-8'); ?>" required>
                <small class="form-text text-muted">
                  Enter the total KSH amount you wish to withdraw. Funds will be drawn first from commission, then from mining profits.
                </small>
              </div>
              <div class="form-group">
                <label for="mpesa_phone_number">M-Pesa Phone Number (For Withdrawal)</label>
                <input type="tel" class="form-control" id="mpesa_phone_number" name="mpesa_phone_number"
                       placeholder="e.g. 0712345678" pattern="0[71]\d{8}" required>
                <small class="form-text text-muted">Ensure this is your M-Pesa registered number where funds will be sent.</small>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Submit Withdrawal Request</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Purchase Modal -->
     <div class="modal fade" id="purchaseModal" tabindex="-1" role="dialog" aria-labelledby="purchaseModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
      <div class="modal-dialog" role="document">
        <form action="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/purchase_ticket_action.php" method="POST" id="purchasePlanForm">
          <?php generate_csrf_token_field(); ?>
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="purchaseModalLabel">Confirm Plan Rental: <span id="modalTicketName">Plan Name</span></h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <p>You are about to rent the <strong><span id="modalTicketNameConfirm">Plan Name</span></strong> plan.</p>
              <p class="mb-1">The rental fee is <strong id="modalTicketPriceDisplay">Ksh 0.00</strong>.</p>
              <?php if (is_logged_in()): ?>
              <p><small class="text-muted">Your Net Available Wallet Balance for New Purchase: Ksh <span id="modalUserWalletBalanceDisplay">0.00</span></small></p>
              <?php endif; ?>
              <hr>

              <!-- Country is now fixed to Kenya only -->

              <div id="paymentMethodsGroup">
                  <div class="form-group">
                    <label>Payment Method:</label>
                    <div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="payment_mpesa_direct" value="mpesa_direct" checked>
                            <label class="form-check-label" for="payment_mpesa_direct">M-Pesa Direct Payment (Instant) <span class="badge badge-success">Recommended</span></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="payment_mpesa_manual" value="mpesa_manual">
                            <label class="form-check-label" for="payment_mpesa_manual">Manual M-Pesa Payment (Paybill)</label>
                        </div>
                        <?php if (is_logged_in()): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="payment_wallet" value="wallet" disabled>
                            <label class="form-check-label" for="payment_wallet">
                                Use Wallet Balance
                                (<span id="walletPaymentOptionBalanceText">Available: Ksh 0.00</span>)
                            </label>
                             <small id="walletInsufficientFundsMsg" class="form-text text-danger d-none">Insufficient net balance for this plan.</small>
                        </div>
                        <?php endif; ?>
                    </div>
                  </div>

                  <div id="mpesaDirectPaymentFields" style="display:block;">
                      <div class="form-group">
                          <label for="mpesa_phone_direct">Your M-Pesa Phone Number:</label>
                          <input type="tel" class="form-control" id="mpesa_phone_direct" name="mpesa_phone_direct" 
                                 placeholder="e.g. 0712345678" pattern="0[71]\d{8}">
                          <small class="form-text text-muted">You will receive a payment prompt on this number.</small>
                      </div>
                      <div class="alert alert-info">
                          <strong>Direct M-Pesa Payment:</strong> Click "Send Payment Request" and you'll receive an M-Pesa payment prompt on your phone. Enter your M-Pesa PIN to complete the payment.
                      </div>
                  </div>

                  <div id="dynamicPaymentInstructionsWrapper" class="payment-instructions-container" style="display:none;">
                      <div id="dynamicPaymentInstructions" class="alert alert-secondary">
                          <!-- Instructions will be loaded here by JavaScript -->
                      </div>
                       <div class="form-group mt-3" id="mpesaTransactionCodeGroup">
                            <label for="mpesa_transaction_code_purchase"><strong>Enter Transaction Code/Reference:</strong></label>
                            <input type="text" class="form-control text-uppercase form-control-sm" id="mpesa_transaction_code_purchase" name="mpesa_transaction_code" placeholder="e.g. RG823ABCDE" pattern="[A-Z0-9]{10,15}" title="Enter the 10-15 character Transaction code (all caps)">
                            <small class="form-text text-muted">Find this code in the confirmation SMS from your mobile money provider.</small>
                      </div>
                  </div>

                  <div id="manualPaymentInstructions" style="display:none;">
                      <div class="alert alert-info">
                          <h6><i class="fas fa-credit-card"></i> Manual M-Pesa Payment Instructions:</h6>
                          <ol>
                              <li>Go to your M-Pesa menu</li>
                              <li>Select <strong>"Pay Bill"</strong></li>
                              <li>Enter Business Number: <strong><?php echo defined('MANUAL_PAYBILL_NUMBER') ? MANUAL_PAYBILL_NUMBER : '174379'; ?></strong></li>
                              <li>Enter Account Number: <strong><?php echo defined('MANUAL_PAYBILL_ACCOUNT') ? MANUAL_PAYBILL_ACCOUNT : 'MINERHUB'; ?></strong></li>
                              <li>Enter Amount: <strong><span class="manual-payment-amount">Ksh 0.00</span></strong></li>
                              <li>Enter your M-Pesa PIN and confirm</li>
                              <li>Copy the transaction code from the SMS confirmation</li>
                              <li>Enter the code below and click "Complete Payment"</li>
                          </ol>
                      </div>
                      <div class="form-group">
                          <label for="manual_mpesa_code"><strong>M-Pesa Transaction Code:</strong></label>
                          <input type="text" class="form-control text-uppercase" id="manual_mpesa_code" name="manual_mpesa_code" placeholder="e.g. RG823ABCDE" pattern="[A-Z0-9]{10,15}">
                          <small class="form-text text-muted">Enter the 10-15 character code from your M-Pesa confirmation SMS.</small>
                      </div>
                  </div>
              </div>


              

              <div id="walletPaymentFields" style="display:none;"> <!-- This is for when wallet payment is chosen -->
                <p class="text-success">You have selected to pay using your wallet balance. The amount of <strong><span id="walletPaymentAmountConfirm">Ksh 0</span></strong> will be requested. Your plan will be activated after admin confirmation.</p>
                <p class="text-info"><small>A Wallet Reference Code will be generated and shown to you upon successful request submission. You can use this code to track your request with support.</small></p>
              </div>

              <input type="hidden" name="ticket_level_id" id="modalTicketIdInput">
              <input type="hidden" name="amount_paid" id="modalTicketPriceInput"> <!-- This will always be KSH -->
            </div>
            <div class="modal-footer">
                <input type="hidden" name="confirm_purchase" value="1">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary" id="submitPurchaseBtn">Submit M-Pesa Code & Request Activation</button>
              <button type="button" class="btn btn-success" id="sendPaymentRequestBtn" style="display:none;">Send Payment Request</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <script>
        // Pass PHP constants/variables to JavaScript
        const BASE_URL_JS = "<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>";
        const IS_ADMIN_JS = <?php echo (get_user_role() === 'ADMIN' && is_logged_in()) ? 'true' : 'false'; ?>;
        const LOGGED_IN_USER_ID_JS = <?php echo is_logged_in() ? json_encode(get_current_user_id()) : 'null'; ?>;
        const USER_EMAIL_JS = <?php echo is_logged_in() ? json_encode(get_user_email()) : 'null'; ?>;
        const CSRF_TOKEN_JS = "<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>";
        const APP_NAME_JS = "<?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>";
        const BOT_DISPLAY_NAME_JS = "<?php echo htmlspecialchars(APP_NAME . ' Bot', ENT_QUOTES, 'UTF-8'); ?>";
        const ADMIN_DISPLAY_NAME_JS = "Sumo";
        const MIN_WITHDRAWAL_JS = <?php echo json_encode(MIN_WITHDRAWAL_AMOUNT); ?>;
        const RENTAL_DURATION_DAYS_JS = <?php echo json_encode(RENTAL_DURATION_DAYS); ?>;
        const MPESA_NUMBER_KE_JS = "<?php echo htmlspecialchars($kenya_mpesa_number_footer, ENT_QUOTES, 'UTF-8'); ?>";
        const WHATSAPP_CONTACT_DISPLAY_JS = "<?php echo htmlspecialchars($whatsapp_display_number_footer, ENT_QUOTES, 'UTF-8'); ?>";
        const WHATSAPP_LINK_NUMBER_JS = "<?php echo htmlspecialchars($whatsapp_link_number_for_wa_me, ENT_QUOTES, 'UTF-8'); ?>";

    </script>
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.8/clipboard.min.js"></script>
    <script src="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>assets/js/main.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/main.js'); ?>"></script>
</body>
</html>
