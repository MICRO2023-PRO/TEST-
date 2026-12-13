<?php
function sendSignupCode(array &$signup): void {
    ensure(mailReady(),'Email delivery is offline. Please contact the hotel to enable verification.');
    ensure(time()>=($_SESSION['signup_resend']??0),'Wait one minute before requesting another code.');
    rateLimit('signup-mail',6);
    $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
    $reference=strtoupper(bin2hex(random_bytes(3)));
    $body="Your Aurelia account verification code is $code.\r\nReference: $reference\r\nThis code expires in 10 minutes. Do not share it. If you did not request it, ignore this email.";
    $hash=password_hash($code,PASSWORD_DEFAULT);
    ensure(hotelMail($signup['email'],'Aurelia account verification',$body),'Unable to send the code. Check the address or try again later.');
    $_SESSION['signup_resend']=time()+60;
    $signup['challenge']=['hash'=>$hash,'ref'=>$reference,'expires'=>time()+600,'attempts'=>0];
    $signup['step']='code';
}

function signupStep(array &$signup,array $data): void {
    $step=$signup['step'];
    ensure(($data['step']??'')===$step,'This step has changed. Please continue below.');
    if(isset($data['back'])){
        $signup['step']=$step==='name'?'email':'name';
        unset($signup['challenge'],$signup['verified_until']);
        return;
    }
    switch($step){
        case 'email':
            rateLimit('signup-email',20);
            $email=emailInput($data['email']??'');
            ensure(str_ends_with($email,'@gmail.com'),'Use an email address ending in @gmail.com.');
            ensure(!val('SELECT id FROM users WHERE email=?',[$email]),'This email is already registered. Please sign in.');
            $signup=['step'=>'name','email'=>$email];
            break;
        case 'name':
            $signup['first']=field($data['first']??'',50);
            $signup['last']=field($data['last']??'',50);
            field($signup['first'].' '.$signup['last']);
            sendSignupCode($signup);
            break;
        case 'code':
            if(isset($data['resend'])){
                sendSignupCode($signup);
                break;
            }
            $challenge=&$signup['challenge'];
            ensure($challenge['expires']>time(),'This code expired. Request a new code.');
            ensure($challenge['attempts']<5,'Too many attempts. Request a new code.');
            $challenge['attempts']++;
            $code=$data['code']??'';
            ensure(is_string($code) && preg_match('/^[0-9]{6}$/D',$code) && password_verify($code,$challenge['hash']),
                'Incorrect code. Check the most recent email and try again.');
            unset($signup['challenge']);
            $signup['step']='password';
            $signup['verified_until']=time()+600;
            break;
        case 'password':
            if(time()>=$signup['verified_until']){
                $signup['step']='name';
                throw new InputError('Verification expired. Please request another code.');
            }
            ensure(isset($data['agree']),'Please accept the hotel policies.');
            account($signup['first'].' '.$signup['last'],$signup['email'],newHash($data['password']??'',$data['confirm']??''));
            unset($_SESSION['signup'],$_SESSION['signup_resend']);
            flash('Gmail verified. Your account is ready. Please sign in.');
            go('auth/login');
    }
}
