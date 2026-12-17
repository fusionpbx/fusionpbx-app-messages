<?php

//block direct web access to this metadata file
	if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
		http_response_code(403);
		exit;
	}

//the inbound message email template is defined in
//resources/templates/email/templates.php and is installed by
//core/email_templates/app_defaults.php
	if ($domains_processed == 1) {

		//seed a unique secret used to sign the time-limited media capability urls
		//check if the setting already exists
		$sql = "select default_setting_uuid from v_default_settings ";
		$sql .= "where default_setting_category = 'message' ";
		$sql .= "and default_setting_subcategory = 'media_secret' ";
		$media_secret = $database->select($sql, null, 'row');
		unset($sql);

		//generate a unique secret when the setting is missing
		if (empty($media_secret)) {

			//build the array
			$x = 0;
			$array['default_settings'][$x]['default_setting_uuid'] = uuid();
			$array['default_settings'][$x]['app_uuid'] = '4a20815d-042c-47c8-85df-085333e79b87';
			$array['default_settings'][$x]['default_setting_category'] = 'message';
			$array['default_settings'][$x]['default_setting_subcategory'] = 'media_secret';
			$array['default_settings'][$x]['default_setting_name'] = 'text';
			$array['default_settings'][$x]['default_setting_value'] = bin2hex(random_bytes(32));
			$array['default_settings'][$x]['default_setting_enabled'] = 'true';
			$array['default_settings'][$x]['default_setting_description'] = 'Secret used to sign the time-limited media capability urls. A unique value is generated on install; it can be overridden globally with message.media.secret in the config file.';
			$x++;

			//add the temporary permission
			$p = new permissions;
			$p->add("default_setting_add", 'temp');

			//save the data
			$database->app_name = 'default_settings';
			$database->app_uuid = '4a20815d-042c-47c8-85df-085333e79b87';
			$database->save($array);
			unset($array);

			//remove the temporary permission
			$p->delete("default_setting_add", 'temp');
		}
		unset($media_secret);

		//the new template system is identified by the core/users
		//resources/templates/email directory, when it is missing the
		//templates.php files are not installed by
		//core/email_templates/app_defaults.php so the template below
		//is installed instead to maintain backwards compatibility
		if (!is_dir(dirname(__DIR__, 2) . '/core/users/resources/templates/email')) {

			//load the email template
			$x = 0;
			$array['email_templates'][$x]['email_template_uuid'] = 'f91bbd91-46a6-4805-9fa3-e622bbb22989';
			$array['email_templates'][$x]['template_language'] = 'en-us';
			$array['email_templates'][$x]['template_category'] = 'message';
			$array['email_templates'][$x]['template_subcategory'] = 'inbound';
			$array['email_templates'][$x]['template_subject'] = 'New message received from ${message_from}';
			$array['email_templates'][$x]['template_body'] = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Helvetica, Arial, sans-serif; background-color: #f4f7f9; color: #444444;">
<table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; margin: 20px auto; background-color: #ffffff; border: 1px solid #e0e7ee; border-radius: 8px; overflow: hidden;">
	<tr>
		<td style="background-color: #dbeafe; padding: 24px 30px; text-align: center; border-bottom: 3px solid #7aa2d3;">
			<h1 style="margin: 0; font-size: 20px; color: #4a6fa5; font-weight: 600;">New Message Received</h1>
		</td>
	</tr>
	<tr>
		<td style="padding: 30px;">
			<p style="margin-top: 0; font-size: 16px; color: #666666; line-height: 1.5;">You have received a new message.</p>
			<table width="100%" border="0" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
				<tr>
					<td style="padding: 10px 0; border-bottom: 1px solid #f0f4f8; font-size: 14px; color: #888888; width: 140px; vertical-align: top;">From</td>
					<td style="padding: 10px 0; border-bottom: 1px solid #f0f4f8; font-size: 15px; color: #333333; vertical-align: top;"><a href="tel:${message_from}" style="color: #2e82d0; text-decoration: none;">${message_from}</a></td>
				</tr>
				<tr>
					<td style="padding: 10px 0; border-bottom: 1px solid #f0f4f8; font-size: 14px; color: #888888; width: 140px; vertical-align: top;">To</td>
					<td style="padding: 10px 0; border-bottom: 1px solid #f0f4f8; font-size: 15px; color: #333333; vertical-align: top;">${message_to}</td>
				</tr>
				<tr>
					<td style="padding: 10px 0;  font-size: 14px; color: #888888; width: 140px; vertical-align: top;">Received</td>
					<td style="padding: 10px 0;  font-size: 15px; color: #333333; vertical-align: top;">${message_date}</td>
				</tr>
			</table>
			<div style="margin-top: 25px; padding: 15px; background-color: #f9fafb; border-left: 4px solid #dbeafe; border-radius: 4px;">
				<p style="margin: 0 0 10px 0; font-size: 13px; font-weight: bold; color: #888888; text-transform: uppercase;">Message</p>
				<div style="margin: 0; font-size: 15px; color: #444444; line-height: 1.6;">${message_text}</div>
			</div>
		</td>
	</tr>
	<tr>
		<td style="padding: 18px 30px; background-color: #fcfdfe; text-align: center; border-top: 1px solid #f0f4f8;">
			<p style="margin: 0; font-size: 12px; color: #aaaaaa; line-height: 1.5;">This is an automated notification from your phone system.</p>
		</td>
	</tr>
</table>
</body>
</html>
HTML;
			$array['email_templates'][$x]['template_type'] = 'html';
			$array['email_templates'][$x]['template_enabled'] = 'true';
			$array['email_templates'][$x]['template_description'] = '';

			//build array of email template uuids
			$uuids = array();
			foreach ($array['email_templates'] as $row) {
				if (is_uuid($row['email_template_uuid'])) {
					$uuids[] = $row['email_template_uuid'];
				}
			}

			//add the email templates to the database
			if (is_array($uuids) && @sizeof($uuids) != 0) {
				$sql = "select * from v_email_templates where ";
				foreach ($uuids as $index => $uuid) {
					$sql_where[] = "email_template_uuid = :email_template_uuid_" . $index;
					$parameters['email_template_uuid_' . $index] = $uuid;
				}
				$sql .= implode(' or ', $sql_where);
				$email_templates = $database->select($sql, $parameters, 'all');
				unset($sql, $sql_where, $parameters);

				//remove templates that already exist from the array
				foreach ($array['email_templates'] as $index => $row) {
					if (is_array($email_templates) && @sizeof($email_templates) != 0) {
						foreach ($email_templates as $email_template) {
							if ($row['email_template_uuid'] == $email_template['email_template_uuid']) {
								unset($array['email_templates'][$index]);
							}
						}
					}
				}
				unset($email_templates, $index);
			}

			//add the missing email templates
			if (is_array($array['email_templates']) && @sizeof($array['email_templates']) != 0) {
				//add the temporary permission
				$p = new permissions;
				$p->add("email_template_add", 'temp');
				$p->add("email_template_edit", 'temp');

				//save the data
				$database->save($array);
				//$message = $database->message;

				//remove the temporary permission
				$p->delete("email_template_add", 'temp');
				$p->delete("email_template_edit", 'temp');
			}

			//remove the array
			unset($array);
		}

	}

?>
