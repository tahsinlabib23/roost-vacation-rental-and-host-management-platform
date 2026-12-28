# F11 phone verification setup

Roost uses the Android SMS Gateway Local Server API. The Android phone sends real SMS messages using its SIM; Laravel generates and validates the verification codes. There is no fake-code or automatic-verification fallback.

1. Install the official Android SMS Gateway app from https://github.com/capcom6/android-sms-gateway and grant its required SMS permissions.
2. Put the phone and this computer on the same trusted Wi-Fi network. The SIM must be able to send SMS; carrier charges may apply.
3. In the Android app, enable **Local Server** and **Start Service**. Note the local URL and Basic Authentication credentials shown there.
4. Add these values to your local `.env` (never commit real credentials):

   ```dotenv
   SMS_GATEWAY_ENABLED=true
   SMS_GATEWAY_URL=http://YOUR_PHONE_LAN_IP:8080
   SMS_GATEWAY_USERNAME=YOUR_GATEWAY_USERNAME
   SMS_GATEWAY_PASSWORD=YOUR_GATEWAY_PASSWORD
   # Optional for dual-SIM phones:
   SMS_GATEWAY_SIM_NUMBER=1
   ```

5. Run `php artisan config:clear`. If the phone's LAN address changes, update the URL. Do not expose the phone's server through public port forwarding. Outside local/testing environments, Roost requires an HTTPS gateway URL.
6. Sign in with a new email-verified host or guest. Open **Verification → Verify phone number**. Existing local accounts keep their recorded exemption and can also verify a real phone.
7. Enter a Bangladesh mobile number in local (`01712345678`) or international (`+8801712345678`) format. Use a phone you control for an actual SMS test.
8. Request the code and enter the code received by SMS. Confirm that phone status becomes **Verified** and normal progress becomes **2 of 3**. ID approval is still separate.

Codes expire after five minutes. There is a 60-second resend cooldown, a five-send hourly limit per account and target number, and five attempts per code. A resend invalidates previous codes only after the gateway accepts the new SMS. Changing a phone number keeps the old verified number until the replacement is confirmed. A number can belong to only one account.

The gateway accepting a request does not prove SMS delivery. Only entering the correct code verifies the number. Offline phones, invalid credentials, malformed responses, and timeouts leave the phone unverified. Codes and gateway credentials are never shown on the website or written to application logs by this feature.

Official setup reference: https://docs.sms-gate.app/getting-started/local-server/
