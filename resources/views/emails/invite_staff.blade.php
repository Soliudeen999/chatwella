@extends('emails.layout.layout')

@php
	$inviteUrl = config('app.frontend_url').'/accept-invite?token='.$token;
@endphp

@section('title', 'You are invited to join '.config('app.name'))
@section('preheader', 'Activate your invitation and start collaborating inside '.config('app.name').'.')

@section('body')
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
		<tr>
			<td align="center" style="padding-bottom: 12px; font-size: 12px; line-height: 18px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #ff7f66;">
				Team Invitation
			</td>
		</tr>

		<tr>
			<td align="center" class="hero-title" style="padding-bottom: 18px; font-size: 52px; line-height: 58px; font-weight: 700; letter-spacing: -1.6px; color: #24355a;">
				Join your workspace and start building faster.
			</td>
		</tr>

		<tr>
			<td align="center" style="padding: 0 0 30px; font-size: 18px; line-height: 30px; color: #67758f;">
				{{ $email }} has been invited to collaborate in {{ config('app.name') }}. Your access is ready, and it only takes one click to get started.
			</td>
		</tr>

		<tr>
			<td align="center" style="padding-bottom: 34px;">
                {{-- JUST PUT AN ACCEPT ICON HERE --}}
			</td>
		</tr>

		<tr>
			<td align="center" style="padding-bottom: 18px;">
				<a href="{{ $inviteUrl }}" style="display: inline-block; padding: 14px 28px; background-color: #033aaf94; border-radius: 10px; color: #ffffff; font-size: 16px; font-weight: 700; line-height: 1; text-decoration: none;">
					Accept\Decline Invitation
				</a>
			</td>
		</tr>

		<tr>
			<td align="center" style="padding-bottom: 26px; font-size: 13px; line-height: 22px; color: #8b96aa;">
				If the button does not work, copy and paste this link into your browser:<br>
				<a href="{{ $inviteUrl }}" style="color: #335d9d; text-decoration: underline; word-break: break-all;">{{ $inviteUrl }}</a>
			</td>
		</tr>

		<tr>
			<td style="border-top: 1px solid #e8edf5; padding-top: 24px; font-size: 15px; line-height: 26px; color: #66758f;">
				<strong style="color: #24355a;">What happens next?</strong><br>
				Create your password, confirm your profile, and you will be ready to collaborate with your team immediately.
			</td>
		</tr>
	</table>
@endsection
