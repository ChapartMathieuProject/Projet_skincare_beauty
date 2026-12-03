<?php
require_once __DIR__ . '/../public/includes/classes/DAO/DAO.php';

require_once __DIR__ . '/../public/includes/classes/Entity/Product.php';
require_once __DIR__ . '/../public/includes/classes/Entity/Brand.php';
require_once __DIR__ . '/../public/includes/classes/Entity/ProductType.php';
require_once __DIR__ . '/../public/includes/classes/Entity/Ticket.php';
require_once __DIR__ . '/../public/includes/classes/Entity/TicketHistory.php';
require_once __DIR__ . '/../public/includes/classes/Entity/LoyaltyPoint.php';
require_once __DIR__ . '/../public/includes/classes/Entity/LoyaltyPoint.php';
require_once __DIR__ . '/../public/includes/classes/Entity/LoyaltyTier.php';
require_once __DIR__ . '/../public/includes/classes/Entity/LoyaltyVoucher.php';


require_once __DIR__ . '/../public/includes/classes/DAO/ProductDAO.php';
require_once __DIR__ . '/../public/includes/classes/DAO/BrandDAO.php';
require_once __DIR__ . '/../public/includes/classes/DAO/ProductTypeDAO.php';
require_once __DIR__ . '/../public/includes/classes/DAO/TicketDAO.php';
require_once __DIR__ . '/../public/includes/classes/DAO/TicketHistoryDAO.php';
require_once __DIR__ . '/../public/includes/classes/DAO/LoyaltyPointDAO.php';
require_once __DIR__ . '/../public/includes/classes/DAO/LoyaltyPointDAO.php';
require_once __DIR__ . '/../public/includes/classes/DAO/LoyaltyTierDAO.php';
require_once __DIR__ . '/../public/includes/classes/DAO/LoyaltyVoucherDAO.php';

require_once __DIR__ . '/../public/includes/classes/Service/LoyaltyService.php';
require_once __DIR__ . '/../public/includes/classes/Service/MailerInterface.php';
require_once __DIR__ . '/../public/includes/classes/Service/LoyaltyService.php';

require_once __DIR__ . '/../public/includes/auth.php';
require_once __DIR__ . '/../public/includes/payment_validation.php';
require_once __DIR__ . '/../public/includes/login_throttle.php';
require_once __DIR__ . '/../public/includes/cart_redirect.php';
require_once __DIR__ . '/../public/includes/cart_availability.php';
require_once __DIR__ . '/../public/includes/stock.php';
