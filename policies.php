<?php
$page_title = "Our Platform Policies";
require_once 'config.php';
require_once 'includes/auth.php'; // For header navigation
require_once 'includes/header.php';
?>

<div class="container mt-5 mb-5">
    <h1 class="mb-4"><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></h1>
    <p class="lead mb-4">At <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>, we believe in transparency and clear guidelines. Please take a moment to read through our policies to understand how our platform operates.</p>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h4 class="mb-0">Core Platform Policies</h4>
        </div>
        <div class="card-body">
            <p>These policies govern your use of the <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> platform, including how earnings are calculated, commissions are awarded, and withdrawals are processed.</p>
        </div>
    </div>


    <!-- Referral Commission Policy -->
    <div class="card shadow-sm mb-4">
        <div class="card-header" id="referral_commission_policy">
            <h5 class="mb-0">
                <button class="btn btn-link text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseReferralPolicy" aria-expanded="true" aria-controls="collapseReferralPolicy">
                    <i class="fas fa-users mr-2 text-primary"></i>Referral Commission Policy
                </button>
            </h5>
        </div>
        <div id="collapseReferralPolicy" class="collapse show" aria-labelledby="referral_commission_policy">
            <div class="card-body">
                <p>Our referral program is designed to reward you for bringing new members to the <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> community. Here’s how it works:</p>
                <ul>
                    <li><strong>Earning Commission:</strong> You will earn a commission of <strong><?php echo htmlspecialchars((defined('REFERRAL_COMMISSION_RATE') ? (REFERRAL_COMMISSION_RATE * 100) . '%' : 'a set percentage'), ENT_QUOTES, 'UTF-8'); ?></strong> on the actual amount paid by a user you referred when they successfully rent their first mining plan, and potentially on subsequent plan rentals as per any ongoing promotions or specific plan terms.</li>
                    <li><strong>Eligibility to Earn:</strong> To be eligible to earn and withdraw referral commissions, you (the referrer) must have an active mining plan or have had at least one mining plan that has completed its earning cycle (i.e., 'expired' status) on <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>. This demonstrates your active participation on our platform.</li>
                    <li><strong>Commission On Hold:</strong> If you refer a new user and they rent a plan, but you (the referrer) do not meet the eligibility criteria above (i.e., you haven't rented a plan yourself or don't have any active/expired plans), any commission earned from that referral will be placed in your "Commission On Hold" balance.</li>
                    <li><strong>Releasing "On Hold" Commissions:</strong> Commissions in your "On Hold" balance will automatically be transferred to your spendable "Commission Balance" as soon as your first mining plan rental becomes active (i.e., payment confirmed by an admin).</li>
                    <li><strong>Withdrawal:</strong> Your spendable "Commission Balance" can be withdrawn once it, combined with your "Mining Profit Balance", meets our minimum withdrawal threshold. Please see the <a href="#withdrawal_policy">Withdrawal Policy</a> for more details.</li>
                    <li><strong>Fair Use:</strong> <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> reserves the right to investigate any suspicious referral activity and take appropriate action, including withholding commissions, if fraudulent behavior is detected.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Mining Profit (Earnings) Policy -->
    <div class="card shadow-sm mb-4">
        <div class="card-header" id="mining_profit_policy">
            <h5 class="mb-0">
                <button class="btn btn-link text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseProfitPolicy" aria-expanded="true" aria-controls="collapseProfitPolicy">
                    <i class="fas fa-coins mr-2 text-warning"></i>Mining Profit (Earnings) Policy
                </button>
            </h5>
        </div>
        <div id="collapseProfitPolicy" class="collapse show" aria-labelledby="mining_profit_policy">
            <div class="card-body">
                <p>Renting a mining plan on <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> allows you to earn daily profits. Here are the specifics:</p>
                <ul>
                    <li><strong>Daily Profit Calculation:</strong> Your daily mining profit is calculated based on the specific mining plan you have rented. Each plan has its own designated daily profit percentage. This percentage is applied to the actual confirmed 'Amount Paid' for that specific rental.</li>
                    <li><strong>Profit Rate at Purchase:</strong> The daily profit percentage applicable to your rental is fixed at the time of purchase (or admin confirmation if the amount/rate was adjusted) and stored with your rental details. Future changes to a plan's general profit rate will not affect your ongoing active rentals.</li>
                    <li><strong>Earning Duration:</strong> You can claim daily profits for the number of days specified by your plan (typically <?php echo htmlspecialchars(RENTAL_DURATION_DAYS, ENT_QUOTES, 'UTF-8'); ?> days), as long as the plan remains active and within its earning period.</li>
                    <li><strong>Claiming Profits:</strong> Daily profits must be manually claimed by you from the "Claim Earnings" page in your dashboard. You can claim once per active plan per calendar day. Unclaimed profits for a past day are generally not recoverable unless specified by a special promotion.</li>
                    <li><strong>Impact of Payment Discrepancies:</strong> If your M-Pesa payment for a plan is less than the advertised plan price, an admin may confirm the payment at the actual amount received. In such cases, the admin may also apply a "Discrepancy Profit Rate" (e.g., 2% per day) for that specific rental. If this happens, your daily profits for that rental will be calculated using this adjusted rate on the actual amount paid. This ensures earnings are proportional to the actual investment confirmed.</li>
                    <li><strong>Profit Wallet:</strong> Claimed profits are added to your "Mining Profit Balance" in Ksh.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Payment, Purchase, and Wallet Policy -->
    <div class="card shadow-sm mb-4">
        <div class="card-header" id="payment_policy">
            <h5 class="mb-0">
                <button class="btn btn-link text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapsePaymentPolicy" aria-expanded="true" aria-controls="collapsePaymentPolicy">
                    <i class="fas fa-credit-card mr-2 text-info"></i>Payment, Purchase, and Wallet Policy
                </button>
            </h5>
        </div>
        <div id="collapsePaymentPolicy" class="collapse show" aria-labelledby="payment_policy">
            <div class="card-body">
                <p>This policy outlines how payments for mining plans are handled and how your <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> wallet functions.</p>
                <h5>Renting a Mining Plan:</h5>
                <ul>
                    <li><strong>M-Pesa Payments:</strong>
                        <ul>
                            <li>When you choose to pay via M-Pesa, you will be provided with payment instructions (our M-Pesa recipient number and the amount).</li>
                            <li>After making the payment, you must submit the M-Pesa Transaction Code you receive via SMS on our platform.</li>
                            <li>Your rental request will be marked as 'awaiting' confirmation. An admin will verify your payment using the transaction code.</li>
                            <li>If your payment is less than the plan price, the admin will record the actual amount received. They may also apply a discrepancy profit rate for that rental (see Mining Profit Policy).</li>
                            <li>Once confirmed, your plan status will change to 'active', and you can start claiming daily profits.</li>
                        </ul>
                    </li>
                    <li><strong>Wallet Balance Payments:</strong>
                        <ul>
                            <li>If you have sufficient funds in your combined "Commission Balance" and "Mining Profit Balance", you can choose to rent a plan using your wallet.</li>
                            <li>Your request to purchase using your wallet balance will also be marked as 'awaiting' and requires admin confirmation. The plan price is considered committed from your balance at this point for the purpose of calculating your net available balance for other transactions.</li>
                            <li>You will receive a "Wallet Reference Code" (e.g., WLTXXXXXXX) for this type of request. Keep this code for your records.</li>
                            <li>Upon admin confirmation, the plan price will be deducted from your wallet (commission balance first, then profit balance), and your plan will become 'active'.</li>
                        </ul>
                    </li>
                    <li><strong>Transaction Codes:</strong> All M-Pesa transaction codes are for single use. Wallet Reference Codes are unique to each wallet purchase request.</li>
                </ul>
                <h5>Your <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> Wallet:</h5>
                <ul>
                    <li><strong>Commission Balance:</strong> Stores spendable referral commissions.</li>
                    <li><strong>Commission On Hold:</strong> Stores referral commissions that are pending your eligibility (see Referral Commission Policy).</li>
                    <li><strong>Mining Profit Balance:</strong> Stores daily profits claimed from your mining plans and any admin-issued rewards you've claimed.</li>
                    <li><strong>Net Available Balance:</strong> When initiating new wallet purchases or withdrawals, your "net available balance" is calculated by considering your current spendable balances minus any amounts already committed to other pending wallet purchases or pending/approved withdrawals.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Withdrawal Policy -->
    <div class="card shadow-sm mb-4">
        <div class="card-header" id="withdrawal_policy">
            <h5 class="mb-0">
                <button class="btn btn-link text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseWithdrawalPolicy" aria-expanded="true" aria-controls="collapseWithdrawalPolicy">
                    <i class="fas fa-hand-holding-usd mr-2 text-success"></i>Withdrawal Policy
                </button>
            </h5>
        </div>
        <div id="collapseWithdrawalPolicy" class="collapse show" aria-labelledby="withdrawal_policy">
            <div class="card-body">
                <p>Accessing your earnings is straightforward. Here’s what you need to know about withdrawals:</p>
                <ul>
                    <li><strong>Minimum Withdrawal Amount:</strong> The minimum amount you can request for withdrawal is Ksh <?php echo htmlspecialchars(MIN_WITHDRAWAL_AMOUNT, ENT_QUOTES, 'UTF-8'); ?>.</li>
                    <li><strong>Eligible Funds:</strong> You can withdraw funds from your combined spendable "Commission Balance" and "Mining Profit Balance". "Commission On Hold" is not eligible for withdrawal until it's released to your spendable balance.</li>
                    <li><strong>Request Process:</strong> To make a withdrawal, visit your "Wallet" page, specify the amount, and provide your M-Pesa registered phone number.</li>
                    <li><strong>Pending Requests:</strong> Your withdrawal request will initially be 'pending'. Our admin team reviews and processes requests.
                    <li><strong>Net Balance Consideration:</strong> The amount you can request for withdrawal is based on your net available balance, which accounts for any funds already committed to pending wallet purchases or other pending/approved withdrawals.</li>
                    <li><strong>Processing Time:</strong> We aim to process withdrawal requests promptly. Processing times can vary, but we strive to complete them within a reasonable timeframe (e.g., 24-72 hours on business days). Delays may occur due to verification requirements or high volume.</li>
                    <li><strong>Payment Method:</strong> Approved withdrawals are typically paid out via M-Pesa to the phone number you provided in your request. Ensure this number is accurate.</li>
                    <li><strong>Status Updates:</strong> You can track the status of your withdrawal request (pending, approved, paid, rejected) in your transaction history.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Privacy Policy -->
    <div class="card shadow-sm mb-4">
        <div class="card-header" id="privacy_policy">
            <h5 class="mb-0">
                <button class="btn btn-link text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapsePrivacyPolicy" aria-expanded="true" aria-controls="collapsePrivacyPolicy">
                    <i class="fas fa-user-secret mr-2 text-secondary"></i>Privacy Policy
                </button>
            </h5>
        </div>
        <div id="collapsePrivacyPolicy" class="collapse show" aria-labelledby="privacy_policy">
            <div class="card-body">
                <p>Your privacy is incredibly important to us at <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>. This policy outlines how we collect, use, protect, and handle your personal information when you use our platform.</p>

                <h5>What Information We Collect</h5>
                <p>To provide you with our services, we may collect the following types of information:</p>
                <ul>
                    <li><strong>Personal Identification Information:</strong> This includes your full name, email address, and phone number, which you provide during registration.</li>
                    <li><strong>Financial Transaction Information:</strong> For M-Pesa payments, we collect the M-Pesa transaction codes you submit for verification. For withdrawals, we collect the M-Pesa phone number you provide for receiving funds. We **do not** store your M-Pesa PIN or full payment instrument details.</li>
                    <li><strong>Referral Program Information:</strong> We store your unique referral code and keep track of users you refer and who referred you, to manage the referral commission program.</li>
                    <li><strong>Platform Usage Data:</strong> We collect information about your interactions with <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>, such as the mining plans you rent, profits you claim, your transaction history, and your wallet balances.</li>
                    <li><strong>Live Chat Information:</strong> If you use our live chat support, we store your chat session details (like your user ID, and the content of your conversation with our support team) to assist you effectively.</li>
                    <li><strong>Technical Information:</strong> Like most websites, we automatically collect some technical data, such as your IP address, browser type, operating system, and access times. This helps us with platform security, analytics, and improving user experience.</li>
                </ul>

                <h5>How We Use Your Information</h5>
                <p>We use the information we collect for several important purposes:</p>
                <ul>
                    <li>To provide, operate, and maintain our mining plan rental services.</li>
                    <li>To process your transactions accurately, including plan rentals (via M-Pesa or wallet balance) and withdrawals.</li>
                    <li>To manage your account, provide customer support (including live chat), and respond to your inquiries.</li>
                    <li>To administer our referral program, calculate, and award commissions.</li>
                    <li>To communicate with you regarding your account, important service updates, and (with your consent, where required by law) promotional offers or news about <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>.</li>
                    <li>To personalize and improve our platform, features, and overall user experience.</li>
                    <li>To monitor platform usage, prevent fraudulent or unauthorized activities, and ensure the security of our services.</li>
                    <li>To comply with applicable legal and regulatory obligations.</li>
                </ul>

                <h5>Sharing Your Information</h5>
                <p>We value your trust and do not sell, trade, or rent your personal identification information to third parties for their marketing purposes.</p>
                <ul>
                    <li>We may share generic, aggregated demographic information (which does not identify any individual) with business partners or advertisers for analysis and reporting.</li>
                    <li>We may use trusted third-party service providers to help us operate our platform (e.g., server hosting, payment processing liaisons, analytics services). We only share information with them to the extent necessary for them to perform these services on our behalf, and they are obligated to protect your information.</li>
                    <li>We may disclose your information if required by law, such as to comply with a subpoena, or if we believe in good faith that disclosure is necessary to protect our rights, protect your safety or the safety of others, investigate fraud, or respond to a government request.</li>
                </ul>

                <h5>Data Security</h5>
                <p>We are committed to protecting your information. We implement a variety of security measures, including administrative, technical, and physical safeguards, to protect against unauthorized access, use, alteration, disclosure, or destruction of your personal information, username, password, transaction information, and other data stored on our platform. While we strive to use commercially acceptable means to protect your Personal Information, remember that no method of transmission over the Internet or method of electronic storage is 100% secure.</p>

                <h5>Cookies and Tracking Technologies</h5>
                <p>Our site may use "cookies" (small files placed on your device) and similar tracking technologies to enhance user experience, remember your preferences, and gather usage statistics. You can instruct your browser to refuse all cookies or to indicate when a cookie is being sent. However, if you do not accept cookies, some parts of our site may not function properly.</p>

                <h5>Your Rights and Choices</h5>
                <p>You may have certain rights regarding your personal information, subject to local data protection laws. These may include the right to access, correct, update, or request deletion of your personal information. To exercise these rights, please contact us. You can also manage your communication preferences for promotional emails.</p>

                <h5>Changes to This Privacy Policy</h5>
                <p><?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> reserves the right to update this privacy policy at any time. When we do, we will post a notification on the main page of our Site and revise the "Last updated" date at the bottom of this policy. We encourage you to frequently check this page for any changes to stay informed about how we are protecting the personal information we collect.</p>

                <h5>Contacting Us</h5>
                <p>If you have any questions about this Privacy Policy, our practices, or your dealings with <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>, please don't hesitate to contact us through our Live Chat support or via email at: <a href="mailto:info@<?php echo strtolower(str_replace(' ', '', htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'))); ?>.com">info@<?php echo strtolower(str_replace(' ', '', htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'))); ?>.com</a>.</p>
            </div>
        </div>
    </div>

    <!-- Live Chat Policy -->
    <div class="card shadow-sm mb-4">
        <div class="card-header" id="live_chat_policy">
            <h5 class="mb-0">
                <button class="btn btn-link text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseChatPolicy" aria-expanded="true" aria-controls="collapseChatPolicy">
                    <i class="fas fa-comments mr-2 text-info"></i>Live Chat Support Policy
                </button>
            </h5>
        </div>
        <div id="collapseChatPolicy" class="collapse show" aria-labelledby="live_chat_policy">
            <div class="card-body">
                <p>Our Live Chat support is here to assist you quickly and efficiently.</p>
                <ul>
                    <li><strong>Availability:</strong> We strive to make our support team available as much as possible. Hours of operation may vary but are generally aimed at providing broad coverage.</li>
                    <li><strong>Purpose:</strong> Live chat is intended for inquiries related to your account, our services, technical issues, or general questions about <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>.</li>
                    <li><strong>Information Collection:</strong> To assist you, our support agents may ask for information to verify your identity or understand your query, such as your username/email or details about a specific transaction. The content of your chat conversations is logged to help us improve our support and for record-keeping.</li>
                    <li><strong>Conduct:</strong> We expect all interactions to be respectful. Abusive language or behavior will not be tolerated and may result in termination of the chat session or further action.</li>
                    <li><strong>Record Keeping:</strong> Chat transcripts may be stored for quality assurance, training, and to maintain a record of support interactions.</li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- General Platform Usage -->
    <div class="card shadow-sm mb-4">
        <div class="card-header" id="usage_policy">
            <h5 class="mb-0">
                <button class="btn btn-link text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseUsagePolicy" aria-expanded="true" aria-controls="collapseUsagePolicy">
                    <i class="fas fa-gavel mr-2 text-dark"></i>Platform Usage Guidelines
                </button>
            </h5>
        </div>
        <div id="collapseUsagePolicy" class="collapse show" aria-labelledby="usage_policy">
            <div class="card-body">
                <p>By using <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>, you agree to the following:</p>
                <ul>
                    <li><strong>Account Security:</strong> You are responsible for maintaining the confidentiality of your account password and for all activities that occur under your account. Please notify us immediately of any unauthorized use.</li>
                    <li><strong>Accurate Information:</strong> You agree to provide accurate and current information during registration and to update it as necessary.</li>
                    <li><strong>Prohibited Activities:</strong> You may not use the platform for any illegal or unauthorized purpose. This includes, but is not limited to, attempting to defraud the system, exploit vulnerabilities, or interfere with the service for other users.</li>
                    <li><strong>Policy Adherence:</strong> Your use of the platform is subject to all policies outlined here and any other terms communicated by <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?>.</li>
                    <li><strong>Modifications:</strong> <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> reserves the right to modify or terminate services or your access to the services for any reason, without notice, at any time.</li>
                </ul>
            </div>
        </div>
    </div>


    <p class="mt-4 text-muted small text-center">
        These policies are effective as of <?php echo date("F j, Y"); ?> and are subject to change. We encourage you to review them periodically.
    </p>
</div>

<?php
require_once 'includes/footer.php';
?>
