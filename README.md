# 🚀 MikhMon Agent System

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/github/license/alijayanet/mikhmon-agent)](LICENSE)
[![GitHub stars](https://img.shields.io/github/stars/alijayanet/mikhmon-agent)](https://github.com/alijayanet/mikhmon-agent/stargazers)

**Automatic WiFi Voucher Sales System for MikroTik Hotspot with Agent/Reseller Features, Payment Gateway, and WhatsApp Integration**

---


## 📸 Screenshot

### Agent Dashboard
![Dashboard Agent](img/agent_dashboard.png)
*Agent dashboard with balance summary and statistics*

### Generate Voucher
![Generate Voucher](img/generate_voucher.png)
*Generate voucher form with modern preview*

### GenieACS Dashboard
![Generate Voucher](img/genieacs.png)
*GenieACS Monitoring*

### Voucher Preview
![Voucher Preview](img/laporan.png)
*Online Voucher sales report preview*

### Admin Panel
![Admin Panel](img/admin_panel.png)
*Administration panel for agent and price management*

### Public Order Page
![Public Order](img/public_order.png)
*Landing page for direct customer purchases link: https://yourdomain.com/public/index.php?agent=AG001*

## 📖 About the Project

MikhMon Agent System is a comprehensive solution for managing WiFi voucher sales based on MikroTik Hotspot with an agent/reseller system. This system allows hotspot owners to sell vouchers through their agents, receive automatic payments, and manage all operations through an intuitive interface.

This project is an advanced development of [MikhMon V3](https://github.com/laksa19/mikhmonv3) with the addition of complete business features.

## 🌟 Main Features

### 🤝 Agent/Reseller System
- Multi-level agents with custom price settings
- Agent balance and transaction management
- Automatic commission system
- Balance top-up through various payment methods

### 💳 Payment Gateway Integration
- Integration with 12+ payment methods (QRIS, Virtual Account, E-Wallet)
- Support for Tripay, Xendit, and other gateways
- Automatic transaction management
- Real-time payment notifications

### 📱 WhatsApp Integration
- Webhook commands for customers and agents
- Automatic notifications via WhatsApp
- Message broadcast system
- Customer service bot

### 🎟️ Voucher Management
- Automatic voucher generation
- Customizable voucher templates
- Print vouchers (thermal & normal)
- Voucher status tracking (active, used, expired)

### 📊 Dashboard & Reporting
- Real-time dashboard for agents
- Daily/weekly/monthly sales reports
- Agent performance statistics
- Export data to various formats

### 🔧 Technical Features
- Responsive design (mobile-friendly)
- RESTful API for integration
- Multi-session MikroTik
- One-click installation
- Auto-fix compatibility issues


### Main Components:
1. **Public Frontend** - Landing page for direct purchases
2. **Agent Panel** - Dashboard for agents/resellers
3. **Admin Panel** - Full control for administrators
4. **API Layer** - RESTful API for integration
5. **Payment Gateway** - Automatic payment integration
6. **WhatsApp Integration** - WhatsApp bot and notifications
7. **Database Layer** - MySQL with optimized structure

## 🚀 Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.2+
- Web Server (Apache/Nginx)
- MikroTik RouterOS

### Quick Installation

1. **Download Files**
   ```bash
   git clone https://github.com/alijayanet/mikhmon-agent.git
   ```
2. **Upload files to hosting and extract

3. **Run Installer**
   Access `http://your-domain/install.php` and follow the instructions.
   
4. **Cronjob Script**
   Access https://your-domain.com/check_cron_path.php

### Additional Configuration

#### WhatsApp Integration
1. Setup webhook in WhatsApp gateway (Fonnte/Wablas/WooWA)
2. Configure in `settings/whatsapp_settings.php`
3. Connect number by scanning QR code

#### Payment Gateway
1. Register at Tripay/Xendit/Duitku
2. Get API keys
3. Configure in `agent-admin/payment_gateway_config.php`

## 🛠️ Technologies Used

- **Backend**: PHP 7.4+, MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 4
- **Router Integration**: MikroTik RouterOS API
- **Payment**: Tripay, Xendit, Duitku API
- **Messaging**: WhatsApp Webhook Integration
- **Charting**: Highcharts
- **QR Code**: Google Charts API
- **UI Framework**: Custom MikhMon UI

## 🤝 Contribution

Contributions are highly welcome! To contribute:

1. Fork this project
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

### Contribution Guidelines
- Follow PHP PSR-12 coding standards
- Add clear code comments
- Test changes before submitting
- Update documentation if necessary

## 📄 License

Distributed under the MIT License. See [LICENSE](LICENSE) for more information.

## 📞 Contact

**Ali Jaya Net** - [@alijayanet](https://github.com/alijayanet)

Project Link: [https://github.com/alijayanet/mikhmon-agent](https://github.com/alijayanet/mikhmon-agent)

## 🙏 Acknowledgements

- [MikhMon V3](https://github.com/laksa19/mikhmonv3) - Base system
- [RouterOS API](https://wiki.mikrotik.com/wiki/Manual:API) - MikroTik integration
- [Font Awesome](https://fontawesome.com/) - Icons
- [Bootstrap](https://getbootstrap.com/) - CSS Framework
- [Highcharts](https://www.highcharts.com/) - Charting library

---

<p align="center">
  Made with ❤️ by Ali Jaya Net
</p>








