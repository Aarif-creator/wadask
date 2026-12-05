# Secondary / Error Captures (`tun-tun-shaur`)

Place secondary or error screenshots here and keep each capture tied to its screen, action, and error message:

| Screen / Route | Action | Error Message | Fix Applied |
| :--- | :--- | :--- | :--- |
| `/voice/numbers` | Open Phone Numbers | `SQLSTATE[42S22]: Unknown column 'name'` on `flows` | Query `flow_name` + `Flow::getNameAttribute()` |
| `/wa-voice-campaigns/create` | Open 5-step wizard | `SQLSTATE[42S22]: Unknown column 'name'` on `contact_groups` | Query `user_group` + `ContactGroup::getNameAttribute()` |
| `/wa-voice-campaigns/create` | Compile Blade view | `ViewException: Unclosed '(' does not match '}'` | Replaced nested `{{name}}`/`{{phone}}` inside `{{ __('...') }}` |
| `/wa-voice-campaigns` (POST) | Submit with groups | `Call to undefined method Contact::groups()` | Filter `Contact::$contact_group` (`encrypted:array`) |
| Sidebar rail | View Voice menu | Missing icons on Voice & Telephony / Voice Campaigns | Mapped to valid vendored Lucide SVGs (`phone`, `activity`, `settings`, `mic`) |
