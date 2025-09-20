# SmartShop - AI-Powered E-commerce Platform

A modern Laravel-based e-commerce platform featuring AI-powered prodAfter seeding, you'll have:

- **Admin**: <admin@example.com> / password
- **Customer**: <customer@smartshop.com> / passwordrecommendations, admin dashboard, and integrated payment processing.

## 🚀 Features

### Core Features

- **User Authentication**: Customer and Admin roles with Laravel Breeze
- **Product Management**: Complete CRUD operations with image uploads
- **Smart Shopping Cart**: Session-based for guests, persistent for users
- **AI-Powered Recommendations**: Personalized product suggestions using Gemini/OpenAI API
- **Stripe Payment Integration**: Secure payment processing with webhooks
- **Admin Dashboard**: Built with Filament PHP for easy management
- **Responsive Design**: Mobile-first design with Tailwind CSS
- **Interactive UI**: Alpine.js for dynamic cart and search functionality

### AI Recommendation System

- **Personalized Recommendations**: Based on user's purchase history and browsing behavior
- **Context-Aware**: Different recommendations for homepage vs product pages
- **Fallback System**: Falls back to popular/featured products when AI fails
- **Advanced Caching**: Smart caching strategy to optimize API calls
- **Multiple AI Providers**: Support for Gemini, OpenAI, and other providers

### Technical Features

- **Code Quality**: PHPStan (max level), Laravel Pint, Blade Formatter
- **Performance**: Eager loading, caching, optimized queries
- **Security**: CSRF protection, validation, authorization middleware
- **Testing**: Unit, Feature, and Browser tests
- **Large Dataset Support**: Efficient import and handling of large product catalogs

## 📋 Requirements

- PHP 8.1 or higher
- Composer
- Node.js 16+ and NPM
- MySQL 8.0 or higher
- Stripe Account (for payments)
- AI API Key (Gemini or OpenAI)

## 🛠 Installation

### 1. Clone and Setup

```bash
cd smartshop
composer install
npm install
npm run build
```

### 2. Environment Configuration

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Configure Environment Variables

Edit `.env` file:

```bash
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smartshop
DB_USERNAME=your_username
DB_PASSWORD=your_password

# AI Configuration
GEMINI_API_KEY=your_gemini_api_key

# Stripe Configuration
STRIPE_KEY=pk_test_your_stripe_publishable_key
STRIPE_SECRET=sk_test_your_stripe_secret_key
```

### 4. Database Setup

```bash
php artisan migrate:fresh --seed
```

### 5. Storage Setup

```bash
php artisan storage:link
```

### 6. Build Assets

```bash
npm run build
# or for development
npm run dev
```

### 7. Start Development Server

```bash
php artisan serve
```

Visit `http://localhost:8000` to see the application.

## 👥 Default User Accounts

After seeding, you'll have:

- **Admin**: <admin@smartshop.com> / password
- **Customer**: <customer@smartshop.com> / password

## 🔧 Code Quality Tools

Run all quality checks:

```bash
composer test
```

Individual tools:

```bash
# Static Analysis (PHPStan)
./vendor/bin/phpstan analyse

# Code Formatting (Laravel Pint)
./vendor/bin/pint

# Fix formatting issues
composer fix

# Run Laravel tests
php artisan test
```

## 📊 Admin Panel

Access the admin panel at `/admin` (requires admin privileges):

- **Dashboard**: Sales analytics and recent orders
- **Products**: Complete product management
- **Orders**: Order tracking and status updates
- **Users**: User management

## 🤖 AI Recommendation System

### How It Works

1. **Data Collection**: Tracks user interactions (views, cart additions, purchases)
2. **AI Processing**: Sends user data to AI API with product catalog
3. **Smart Caching**: Caches recommendations for 60 minutes
4. **Fallback**: Uses featured/popular products if AI fails

### Configuration

- **Gemini API** (default): Set `GEMINI_API_KEY`

### API Rate Limiting

To avoid burning through API credits:

- Recommendations are cached for 60 minutes
- Only generates new recommendations when cache expires
- Fallback system reduces API dependency

## 💳 Payment Processing

### Stripe Integration

1. **Setup**: Configure Stripe keys in `.env`
2. **Test Mode**: Use Stripe test cards for development
3. **Webhooks**: Configure webhook endpoint for payment confirmations

### Test Cards

- **Success**: 4242 4242 4242 4242
- **Decline**: 4000 0000 0000 0002

## 🧪 Testing

### Run All Tests

```bash
php artisan test
```

### Test Categories

- **Unit Tests**: Model logic and services
- **Feature Tests**: HTTP endpoints and workflows
- **Browser Tests**: Full user interactions with Laravel Dusk

### Key Test Areas

- User authentication and authorization
- Product CRUD operations
- Cart functionality
- Order processing
- Payment integration
- AI recommendation system

## 📈 Performance Optimization

### Database

- Proper indexing on frequently queried columns
- Eager loading to prevent N+1 queries
- Database query optimization

### Caching

- AI recommendations cached for 60 minutes
- Route caching for production
- View caching for static content

### Assets

- Vite for optimized asset bundling
- CSS and JS minification
- Image optimization recommendations

## 🚀 Deployment

### Production Checklist

1. **Environment**:

   ```bash
   APP_ENV=production
   APP_DEBUG=false
   ```

2. **Optimize**:

   ```bash
   composer install --optimize-autoloader --no-dev
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   npm run build
   ```

3. **Security**:
   - Set up SSL certificate
   - Configure proper file permissions
   - Set secure session/cookie settings

4. **Database**:
   - Run migrations: `php artisan migrate --force`
   - Setup database backups

5. **Queue Workers** (if needed):

   ```bash
   php artisan queue:work
   ```

## 🏗 Architecture

### Directory Structure

```bash
app/
├── Filament/Admin/           # Admin panel resources
├── Http/Controllers/         # Web and API controllers
├── Models/                   # Eloquent models
├── Services/                 # Business logic services
└── Http/Middleware/          # Custom middleware

resources/
├── views/                    # Blade templates
├── js/app.js                 # Alpine.js components
└── css/app.css               # Tailwind CSS

database/
├── migrations/               # Database schema
├── factories/                # Model factories
└── seeders/                  # Data seeders
```

### Key Services

- **CartService**: Shopping cart management
- **OrderService**: Order processing and payment
- **AiRecommendationService**: AI-powered recommendations

## 🤝 Contributing

1. Fork the repository
2. Create feature branch: `git checkout -b feature/amazing-feature`
3. Run code quality checks: `composer test`
4. Commit changes: `git commit -m 'Add amazing feature'`
5. Push branch: `git push origin feature/amazing-feature`
6. Open Pull Request

## 📄 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## 🆘 Support

For support and questions:

1. Check existing issues in the repository
2. Create a new issue with detailed description
3. Include error logs and environment details

## 🔮 Future Enhancements

- Multi-vendor marketplace support
- Advanced analytics dashboard
- Product reviews and ratings
- Wishlist functionality
- Social media integration
- PWA (Progressive Web App) support
- Multi-language support
- Advanced search with filters
- Inventory management
- Coupon and discount system
