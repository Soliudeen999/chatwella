@extends('emails.layout.layout')


@section('title', 'Email Verification')
@section('preheader', 'Activate your email and start enjoying our services.')

@section('body')
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
		<tr>
			<td align="center" style="padding-bottom: 12px; font-size: 12px; line-height: 18px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #ff7f66;">
				Email Verification
			</td>
		</tr>

		<tr>
			<td align="center" class="hero-title" style="padding-bottom: 18px; font-size: 52px; line-height: 58px; font-weight: 700; letter-spacing: -1.6px; color: #24355a;">
				Verify your email and start enjoying our services.
			</td>
		</tr>

		<tr>
			<td align="center" style="padding: 0 0 30px; font-size: 18px; line-height: 30px; color: #67758f;">
				Your email verification code is <strong>{{ $otp->code }}</strong>. Please enter this code in the app to verify your email address and start using our services. The code expires {{ $otp->expires_at->diffForHumans() }}, so make sure to use it before it expires.
			</td>
		</tr>

		{{-- <tr>
			<td align="center" style="padding-bottom: 34px;">
                JUST PUT AN ACCEPT ICON HERE
			</td>
		</tr> --}}


		<tr>
			<td style="border-top: 1px solid #e8edf5; padding-top: 24px; font-size: 15px; line-height: 26px; color: #66758f;">
				<strong style="color: #24355a;">What happens next?</strong><br>
				Enter the verification code in the app to confirm your email address and start using our services.
			</td>
		</tr>
	</table>
@endsection
