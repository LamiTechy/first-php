# Gas Station POS System

A complete Point of Sale system for gas stations selling LPG/cooking gas.

## ✨ NEW FEATURES
- **Payment Method Tracking**: Track sales by POS, Cash, or Transfer
- **Payment appears on receipts** 
- **Payment breakdown in daily and monthly reports**

## 🚀 Quick Start (Local - XAMPP)

1. Install XAMPP from https://www.apachefriends.org/
2. Extract this folder to: `C:\xampp\htdocs\`
3. Start Apache and MySQL in XAMPP
4. Open phpMyAdmin: http://localhost/phpmyadmin
5. Import the `database.sql` file
6. Access: http://localhost/gas-pos/admin.php

## 🌐 Deploy Online

See **DEPLOYMENT_GUIDE.txt** for detailed instructions on deploying to:
- Free hosting (InfinityFree)
- Paid hosting (Namecheap, Hostinger, etc.)
- VPS (Ubuntu)

## 📱 Features

### Admin Panel (admin.php)
- Add gas stock when goods arrive
- Update gas prices
- View restock history

### Point of Sale (pos.php)
- Enter kilograms sold
- **Select payment method: POS / Cash / Transfer**
- Auto-calculate total
- Print receipt with payment method

### Daily Report (daily_report.php)
- View all today's sales
- **Payment method breakdown (POS/Cash/Transfer)**
- Total revenue and gas sold
- Remaining stock

### Monthly Report (monthly_report.php)
- Select any month/year
- **Payment method breakdown**
- Daily sales breakdown
- Best selling days
- Restock history
- Profit analysis

## 💳 Payment Methods

The system now tracks three payment methods:

1. **💳 POS** - Card payments (debit/credit)
2. **💵 Cash** - Cash payments
3. **📱 Transfer** - Bank transfers/mobile payments

Each receipt shows the payment method used, and all reports include payment method breakdowns.

## 📦 System Requirements

- PHP 7.0 or higher
- MySQL 5.6 or higher
- Web server (Apache/Nginx)
- Web browser

## 🔧 Configuration

Edit `config/database.php` to change database settings:

```php
$host = 'localhost';
$dbname = 'gas_station_pos';
$username = 'root';
$password = '';
```

## 📊 Default Settings

- Currency: Nigerian Naira (₦)
- Database: gas_station_pos
- Initial Stock: 0 KG
- Initial Price: ₦0 per KG

## 🎯 First Time Setup

1. Go to Admin Panel
2. Add your first gas stock (e.g., 500 KG at ₦1500 per KG)
3. Start selling at POS
4. Select appropriate payment method for each sale
5. View reports anytime

## 📁 File Structure

```
gas-pos/
├── admin.php              # Admin panel
├── pos.php               # Point of sale
├── daily_report.php      # Daily sales report
├── monthly_report.php    # Monthly sales report
├── print_receipt.php     # Receipt printing
├── database.sql          # Database setup
├── config/
│   └── database.php      # Database connection
├── README.txt            # This file
└── DEPLOYMENT_GUIDE.txt  # Detailed deployment instructions
```

## 🚨 Important Notes

1. **Backup regularly**: Export your database weekly
2. **Secure your admin panel**: Consider adding password protection
3. **Test locally first**: Use XAMPP before deploying online
4. **Keep database credentials secure**: Never share or expose them

## 📖 Documentation

- **README.txt** - This file (quick start)
- **DEPLOYMENT_GUIDE.txt** - Complete deployment instructions for all platforms

## 🆘 Troubleshooting

### Database connection failed?
- Check credentials in config/database.php
- Make sure MySQL is running

### Blank page?
- Check PHP error logs
- Ensure all files are uploaded
- Verify PHP version (7.0+)

### Can't see payment method?
- Re-import database.sql
- Check if payment_method column exists in sales table

For more help, see DEPLOYMENT_GUIDE.txt

## 💡 Tips

- Default payment method is "Cash"
- Use POS for card transactions
- Use Transfer for mobile banking
- Receipts automatically show payment method
- Reports track payment breakdown

---

**Ready to start?** Follow the Quick Start guide above or see DEPLOYMENT_GUIDE.txt for online deployment!

**Currency Note:** System uses Nigerian Naira (₦). To change currency symbol, edit the PHP files and replace ₦ with your currency.
