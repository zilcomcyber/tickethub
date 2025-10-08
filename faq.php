<?php
$page_title = "Frequently Asked Questions";
require_once 'config.php';
require_once 'includes/auth.php'; // For header navigation
require_once 'includes/header.php';
?>

<div class="container mt-5 mb-5">
    <h1 class="mb-4"><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></h1>
    <p class="lead mb-4">Got questions? We've got answers! Find quick solutions to common queries about <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> below.</p>

    <div class="accordion" id="faqAccordion">

        <!-- General Questions -->
        <h4 class="mb-3 mt-4 text-primary">General Questions</h4>
        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingOne">
                <h5 class="mb-0">
                    <button class="btn btn-link text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                        What is <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> all about?
                    </button>
                </h5>
            </div>
            <div id="collapseOne" class="collapse show" aria-labelledby="headingOne" data-parent="#faqAccordion">
                <div class="card-body">
                    <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> is your gateway to the world of Bitcoin mining, simplified! We offer a platform where you can rent Bitcoin mining power through various mining plans. Our goal is to make mining accessible and rewarding. You can earn daily profits from your rented plans and also boost your earnings by inviting friends through our referral program.
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingTwo">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                        How do I get started and begin earning?
                    </button>
                </h5>
            </div>
            <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#faqAccordion">
                <div class="card-body">
                    Getting started is easy! Here’s your path to earning:
                    <ol>
                        <li><strong>Create Your Account:</strong> <a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>signup.php">Sign up for a free account</a>. It only takes a few moments.</li>
                        <li><strong>Choose a Mining Plan:</strong> Explore our <a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>tickets.php">mining plans</a> and rent one that suits your goals. We have options for everyone, from beginners to experienced miners.</li>
                        <li><strong>Claim Daily Profits:</strong> Once your plan is active, you can start claiming your daily mining profits. Head over to the "Claim Earnings" page each day.</li>
                        <li><strong>Share & Earn More:</strong> Use your unique referral link (found on your dashboard or "Referrals" page) to invite friends. When they rent a plan, you earn a commission! (See our <a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>policies.php#referral_commission_policy">Referral Policy</a> for details on eligibility.)</li>
                    </ol>
                </div>
            </div>
        </div>

        <!-- Mining Plans & Profits -->
        <h4 class="mb-3 mt-4 text-primary">Mining Plans & Profits</h4>
        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingThree">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                        How are my daily mining profits calculated?
                    </button>
                </h5>
            </div>
            <div id="collapseThree" class="collapse" aria-labelledby="headingThree" data-parent="#faqAccordion">
                <div class="card-body">
                    Your daily mining profits depend on the specific plan you've rented. Each plan has its own daily profit percentage, which is applied to the amount you paid for that plan. For example, if your plan costs Ksh 10,000 and has a 9% daily profit rate, you'd be eligible to claim Ksh 900 each day. You can claim these profits daily for the duration specified by your plan (typically <?php echo htmlspecialchars(RENTAL_DURATION_DAYS, ENT_QUOTES, 'UTF-8'); ?> days).
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingFour">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                        How do I claim my daily mining profits?
                    </button>
                </h5>
            </div>
            <div id="collapseFour" class="collapse" aria-labelledby="headingFour" data-parent="#faqAccordion">
                <div class="card-body">
                    It's simple! Just visit the "Claim Earnings" page in your dashboard. You'll see a list of your active mining plans that are eligible for a profit claim today. Click the "Claim" button for each plan to add the profits to your Mining Profit Balance. Remember, you can claim once per plan per day.
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingFive">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                        What happens if I pay less than the plan price via M-Pesa?
                    </button>
                </h5>
            </div>
            <div id="collapseFive" class="collapse" aria-labelledby="headingFive" data-parent="#faqAccordion">
                <div class="card-body">
                    If you make an M-Pesa payment that is less than the price of the mining plan you selected, our admin team will review it. When confirming your payment, the admin will update the 'Amount Paid' to reflect what was actually received. You then have two possibilities for your daily profit rate for that specific rental:
                    <ul>
                        <li>If the admin applies a "Discrepancy Profit Rate" (typically 2% per day) due to the shortfall, your daily earnings for that plan will be calculated based on this lower rate and the actual amount paid.</li>
                        <li>If the admin does not apply the discrepancy rate, your daily earnings will be based on the plan's original profit percentage but applied to the actual (lower) amount you paid.</li>
                    </ul>
                    This adjustment ensures fairness and transparency. The admin's notes during confirmation might provide more details.
                </div>
            </div>
        </div>

        <!-- Referrals & Commissions -->
        <h4 class="mb-3 mt-4 text-primary">Referrals & Commissions</h4>
        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingSix">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseSix" aria-expanded="false" aria-controls="collapseSix">
                        How does the referral program work?
                    </button>
                </h5>
            </div>
            <div id="collapseSix" class="collapse" aria-labelledby="headingSix" data-parent="#faqAccordion">
                <div class="card-body">
                    Our referral program is a great way to earn extra! Once you sign up, you get a unique referral link. Share this link with friends, family, or your online network. If someone signs up using your link and rents a mining plan, you'll earn a commission (currently <?php echo htmlspecialchars((defined('REFERRAL_COMMISSION_RATE') ? (REFERRAL_COMMISSION_RATE * 100) . '%' : 'a percentage'), ENT_QUOTES, 'UTF-8'); ?>) based on the actual amount they paid for their plan.
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingSeven">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseSeven" aria-expanded="false" aria-controls="collapseSeven">
                        What is "Commission On Hold" and why do I have it?
                    </button>
                </h5>
            </div>
            <div id="collapseSeven" class="collapse" aria-labelledby="headingSeven" data-parent="#faqAccordion">
                <div class="card-body">
                    To be eligible to earn and withdraw referral commissions, you (the referrer) need to have at least one active or previously active (expired) mining plan yourself. This shows you're an active participant in our platform.
                    <br><br>
                    If you refer someone and they rent a plan *before* you've rented your first plan (or if you don't have any active/expired plans), any commission you earn from that referral will be placed "On Hold".
                    <br><br>
                    Don't worry, this commission isn't lost! As soon as your own first mining plan becomes active, any "Commission On Hold" will automatically be moved to your spendable "Commission Balance". You can find more details in our <a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>policies.php#referral_commission_policy">Referral Commission Policy</a>.
                </div>
            </div>
        </div>

        <!-- Payments & Withdrawals -->
        <h4 class="mb-3 mt-4 text-primary">Payments & Withdrawals</h4>
         <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingEight">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseEight" aria-expanded="false" aria-controls="collapseEight">
                        What payment methods can I use to rent a mining plan?
                    </button>
                </h5>
            </div>
            <div id="collapseEight" class="collapse" aria-labelledby="headingEight" data-parent="#faqAccordion">
                <div class="card-body">
                    You can rent mining plans using two methods:
                    <ul>
                        <li><strong>M-Pesa:</strong> Follow the instructions provided when you select a plan. You'll make a payment to our designated M-Pesa number and then submit the M-Pesa transaction code on our platform for verification.</li>
                        <li><strong>Wallet Balance:</strong> If you have sufficient funds in your <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> wallet (from commissions or claimed profits), you can use this balance to rent new plans. This type of purchase also requires admin confirmation before the plan becomes active.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingNine">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseNine" aria-expanded="false" aria-controls="collapseNine">
                        How do wallet purchases work? What is a Wallet Reference Code?
                    </button>
                </h5>
            </div>
            <div id="collapseNine" class="collapse" aria-labelledby="headingNine" data-parent="#faqAccordion">
                <div class="card-body">
                    When you choose to rent a plan using your available wallet balance, your request is submitted to our admin team for confirmation. The funds are considered committed from your balance at this point. Upon successful submission, you'll receive a unique "Wallet Reference Code" (e.g., WLTXXXXXXX). Please keep this code safe; you might need it if you contact support about your wallet purchase. Once an admin confirms your wallet purchase, your new plan will become active.
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingTen">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseTen" aria-expanded="false" aria-controls="collapseTen">
                        How do I withdraw my earnings?
                    </button>
                </h5>
            </div>
            <div id="collapseTen" class="collapse" aria-labelledby="headingTen" data-parent="#faqAccordion">
                <div class="card-body">
                    You can request a withdrawal once your total available balance (which includes your spendable commission balance and your mining profit balance) meets the minimum withdrawal amount of Ksh <?php echo htmlspecialchars(MIN_WITHDRAWAL_AMOUNT, ENT_QUOTES, 'UTF-8'); ?>.
                    <br><br>
                    To request a withdrawal:
                    <ol>
                        <li>Go to your "Wallet" page.</li>
                        <li>Enter the amount you wish to withdraw.</li>
                        <li>Provide your M-Pesa registered phone number.</li>
                        <li>Submit the request.</li>
                    </ol>
                    Our admin team will then process your request. Please note that funds committed to pending wallet purchases or other pending/approved withdrawals are not available for a new withdrawal request. For more details, see our <a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>policies.php#withdrawal_policy">Withdrawal Policy</a>.
                </div>
            </div>
        </div>

        <!-- Account & Support -->
        <h4 class="mb-3 mt-4 text-primary">Account & Support</h4>
        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingEleven">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseEleven" aria-expanded="false" aria-controls="collapseEleven">
                        Is my personal information secure?
                    </button>
                </h5>
            </div>
            <div id="collapseEleven" class="collapse" aria-labelledby="headingEleven" data-parent="#faqAccordion">
                <div class="card-body">
                    Absolutely. We take your privacy and data security very seriously. We use appropriate security measures to protect your personal information. For complete details on how we handle your data, please read our <a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>policies.php#privacy_policy">Privacy Policy</a>.
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header" id="headingTwelve">
                <h5 class="mb-0">
                    <button class="btn btn-link collapsed text-dark font-weight-bold" type="button" data-toggle="collapse" data-target="#collapseTwelve" aria-expanded="false" aria-controls="collapseTwelve">
                        How can I contact support if I have an issue?
                    </button>
                </h5>
            </div>
            <div id="collapseTwelve" class="collapse" aria-labelledby="headingTwelve" data-parent="#faqAccordion">
                <div class="card-body">
                    We're here to help! You can reach our support team through the Live Chat feature available on our website (look for the chat icon!). Our team is available to assist you with any questions or issues you might encounter.
                </div>
            </div>
        </div>

    </div>

    <p class="mt-5 text-center">
        Still have questions? Don't hesitate to <a href="policies.php" id="faqContactLink" class="open-chat-trigger">chat with our support team</a>!
    </p>
</div>

<?php
require_once 'includes/footer.php';
?>

