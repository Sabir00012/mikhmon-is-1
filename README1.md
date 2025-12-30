### MIKHMON V3

#### Download update.zip
[update.zip](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/download/update.zip){:target="_blank"}

### Changelog

#### Update 06-30 2021 V3.20
1. Fixed typo in profile ```on-login``` script.
	- Please update user profile from Mikhmon by opening each user profile, then click Save.

#### Update 24-01 2021
1. Added docker-compose.yml for test-lab. Added MikroTik RouterOS image.
	- git clone project
	- open project folder in terminal
	- run terminal command --> docker-compose up -d
	- go to localhost:8081. write ip address 192.168.88.1. write password 12345. apply configuration.
	- go to localhost:8080. user:mikhmon password:1234. add router. ip address 172.27.0.7, user:admin, password: 12345. write 'test' other inputs. lastly click save button
	- for stop --> docker-compose down
	
#### Update 09-08 2020 V3.19
1. Added remaining voucher count in "option comment" on user list page.

#### Update 04-07 2020
1. Added Dockerfile for test
	- git clone project
	- docker build --tag mikhmonv3 .
	- docker run --rm -i -t -p 8080:80 --name="mkhmn1" mikhmonv3
	- go to localhost:8080

#### Update 08-16 2019 V3.18
1. Added selling price. (Price displayed on voucher)

	*Update user profile, fill in selling price and also update the voucher template, please download at [website](https://laksa19.github.io/?mikhmon/v3/voucher)
	
2. For Termux users, uninstall Mikhmon then install again.

#### Update 08-06 2019 V3.17
1. Fixed live report.
2. Fixed generate users.
3. Added idle timeout (auto logout).
4. Added MikroTik IP ping in session settings.

#### Update 07-14 2019 V3.16
1. Added address pool in add user profile and edit user profile
2. New update notification in admin settings

#### Update 07-02 2019 V3.15
1. Updated RouterOS API to support v6.45.x

#### Update 05-09 2019 V3.14
1. Fixed time zone for print / quick print.
2. Added comment input after user comment changes to expiry date.

	![314](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/3.14.gif)

#### Update 04-06 2019 V3.13 r7
1. Fixed add user profile (failed to create monitor profile in scheduler).
2. Fixed edit profile (remove monitor profile for expired mode none).
3. Added monitor profile indicator on user profile list page and edit user profile (Green = Monitor Profile active, Orange = Monitor Profile inactive).

	``` Monitor Profile is a scheduler that checks user expiry ```

	![indicator](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/profile-indicator.png)

#### Update 04-02 2019 V3.13 r6
1. Fixed date and time calculation for monitor user profile.
2. Changed global function to local function.

	Please update user profiles again (open user profile from Mikhmon, save each user profile again).

	After updating user profile, delete all environments (system -> scripts -> environment).

	![delenvironment](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/delenvironment.gif)

	Video Link [Update Profile v3.13 r6](https://drive.google.com/file/d/1ezFG0yxr3LOTgymH_ivUulF8MVevO2-V/view?usp=sharing)

#### Update 03-31 2019 V3.13 r5
1. Fixed user profile (user expired at month change). Please update user profiles again.
	[https://github.com/laksa19/mikhmonv3/issues/5](https://github.com/laksa19/mikhmonv3/issues/5)

#### Update 03-30 2019 V3.13 r4
1. Fixed edit user.
2. Added profile name in comment filter (user list).
3. Added delete expired user (click expired in comment column user list).
4. Fixed print sales report.

#### Update 03-27 2019 V3.13 r3
1. Fixed edit profile.
2. Fixed userlist (duplicate comment in filter/user filter based on comment).
3. Added changelog on About page.

#### Update 03-22 2019 V3.13 r2
1. Fixed user profile, for duplicate sales data (2-digit user). Please update user profiles again.

#### Update 03-21 2019 V3.13 r1
1. Fixed user profile, for sales data not showing in Mikhmon. Please update user profiles again.

#### Update 03-20 2019 V3.13
1. Fixed QR Code. No longer using Google chart API.
2. Changed QR Code variable to <?= $qrcode ?> without ```<img>``` tag.
	  
   ! Adjustment needed for hotspot template, change 
  ```<img src="<?= $qrcode ?>" >``` to ```<?= $qrcode ?>``` without ```<img>``` tag. For those using default template, can reset default template to adjust QR Code.
	  
   For other voucher templates, to adjust QR Code size, you can add the following style.
   
```html
<style>
  .qrcode{
  height:80px;
  width:80px;
  }
</style>
```

![newqr](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/newqr.gif)
   
3. Removed Grace period.
4. Removed user start and end info.
5. Changed expired mode.
	
	This NEW mode no longer uses per-user scheduler. Instead, expiry date information will be moved to user comment after login.

---

# MikhMon Agent System

🚀 **Automatic WiFi Voucher Sales System for MikroTik Hotspot**

Complete system for managing WiFi voucher sales with multiple agents, payment gateway, and direct profile links for hotspot login page.

---

#### Update 03-12 2019 V3.12 r1
1. Fixed user profile. Minimized user deletion immediately after login. !Please update user profile from Mikhmon.

#### Update 03-08 2019 V3.12
1. Fixed remove session.
2. Added print for report
3. Added filter by comment and date range. (Mikhmon Online).

#### Update 02-14 2019 V3.11
1. Fixed blank dashboard.
2. Replaced Bluetooth Print with Quick Printer
3. Added Quick Print. Guide: https://youtu.be/KGAsHU0qOBA

#### Update 02-06 2019 V3.10
1. Fixed delete logo.
2. Added language selection.
3. Support for voucher printing from Android. Tested on Zjiang Thermal Bluetooth Printer - ZJ-5802.
Guide: https://laksa19.github.io/printBT.html

#### Update 02-01 2019 V3.9 r3
1. Fixed empty session check on admin page
2. Fixed resume report, to display previous month's summary.

#### Update 01-29 2019 V3.9 r2
1. Fixed dashboard page load time.
2. Fixed logo upload page.

#### Update 01-29 2019 V3.9 r1
1. Fixed voucher template editor.
2. Added table sorting.
3. Fixed hotspot user reset.

#### Update 01-27-2019 V3.9
1. Fixed CSS, added Blue and Green themes.
2. Connection check before entering dashboard and changing session.
3. Added active Mikhmon session indicator.
4. Added Resume Report feature.

#### Update 01-22-2019 V3.8
1. Fixed Theme.
2. Traffic dashboard with Highchart.
3. Added Traffic Monitor feature.

#### Update 01-17-2019 V3.7
1. Added Light Theme.
2. Added theme change menu in navbar.

#### Update 12-21-2018 V3.6 r1
1. Added Live Report

#### Update 12-1-2018 V3.6
1. Added progress bar.
2. Enable price use decimal (.).
3. Filter report by prefix.
4. Export user to script.
5. Export user to csv.
6. Changed print column to button and added comment selection in user list.
7. Changed voucher print method from user list.
6. Beautified template editor and added view voucher button.

#### Update 11-9-2018 V3.5
1. Added traffic chart. Adjust Max Rx and Tx in Settings.
2. Added filter selection in Report and User Log.

#### Update 10-30-2018 V3.4
1. Added space check in user profile name.
2. Added user profile and comment in Report. What needs to be done is update user profile from Mikhmon, open the user profile you want to update then click Save.
3. Added filter by hotspot server in Hotspot Active.

#### Update 10-24-2018 V3.3
1. Changed menu structure.
2. Added Hotspot Cookie and System Scheduler.
3. Changed Generate User. Removed letters l,L,q,Q,o,O and numbers 1 and 0.
4. Fixed remove user.

#### Update 09-10-2018 V3.2
1. Added Time Left column in Hotspot Active.
2. Added Parent Queue in Add and Edit User Profile (How to use? please learn about MikroTik Simple Queue).
3. Adjusted Data Limit format to Byte Binary ([base 2](https://www.gbmb.org/gigabytes)).
4. Reformatted Uptime.
