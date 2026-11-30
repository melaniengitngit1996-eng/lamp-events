@component('mail::message')
 
<b>Hi {{ $name }},</b>

We sincerely apologize for any inconvenience, but we were <b>unable to confirm your slot at Calamba Tent for the {{ $event_name }}</b> due to an unsettled balance.

To ensure that you can still participate, we have <b>rebooked your slot as an online registration</b>.

Here’s your updated ticket:

@component('mail::button', ['url' => $url])
<center>View Ticket</center>
@endcomponent

For any questions or assistance, please don’t hesitate to <b>contact your local registrars</b>.

Again, we apologize for the inconvenience and thank you for your understanding. We look forward to seeing you online!

Blessings,<br>
{{ config('app.name') }}
@endcomponent