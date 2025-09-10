# Smart Ticket Triage

A Laravel 11 + Vue 3 application for intelligent ticket classification using OpenAI.

## Features

- **Ticket Management**: Create, view, and update support tickets
- **AI Classification**: Automatic ticket categorization using OpenAI GPT
- **Manual Override**: Users can manually set ticket categories
- **Dashboard**: Statistics and charts for ticket analysis
- **Export**: CSV export functionality
- **Dark/Light Theme**: Toggle between themes
- **Real-time Updates**: Polling for classification completion

## Quick Start

### 1. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

### 2. Environment Setup

```bash
# Copy environment file
cp env.example .env

# Generate application key
php artisan key:generate
```

### 3. Database Setup

```bash
# Create database (MySQL)
# Update .env with your database credentials

# Run migrations
php artisan migrate

# Seed sample data
php artisan db:seed --class=TicketSeeder
```

### 4. Build Frontend

```bash
# Build for production
npm run build

# Or run in development mode
npm run dev
```

### 5. Start Queue Worker

```bash
# Start the queue worker for ticket classification
php artisan queue:work
```

### 6. Run Application

```bash
# Start Laravel development server
php artisan serve --port=8000
```

Visit `http://localhost:8000` to access the application.

## Configuration

### OpenAI Integration

Set these environment variables in `.env`:

```env
OPENAI_API_KEY=your_openai_api_key_here
OPENAI_CLASSIFY_ENABLED=true
OPENAI_CLASSIFY_RATE_PER_MINUTE=10
```

### Queue Configuration

The application uses database queues by default. Make sure your `.env` has:

```env
QUEUE_CONNECTION=database
```

## Usage

### Creating Tickets

1. Navigate to the Tickets page
2. Click "New Ticket"
3. Fill in subject and description
4. Click "Create Ticket"

### Classifying Tickets

1. Find an unclassified ticket
2. Click the "Classify" button
3. The system will automatically categorize the ticket
4. Results appear in real-time

### Manual Classification

1. Open a ticket detail page
2. Select a category from the dropdown
3. Add notes if needed
4. Changes are saved automatically

### Dashboard

View statistics and charts on the Dashboard page:
- Total tickets count
- Classification status
- Tickets by status (pie chart)
- Tickets by category (bar chart)

## API Endpoints

- `GET /api/tickets` - List tickets with filters
- `POST /api/tickets` - Create new ticket
- `GET /api/tickets/{id}` - Get ticket details
- `PATCH /api/tickets/{id}` - Update ticket
- `POST /api/tickets/{id}/classify` - Classify ticket
- `GET /api/stats` - Get dashboard statistics

## Commands

```bash
# Bulk classify unclassified tickets
php artisan tickets:classify-bulk --limit=10
```

## Technology Stack

- **Backend**: Laravel 11, PHP 8.2
- **Frontend**: Vue 3 (Options API), Vue Router
- **Database**: MySQL with ULID primary keys
- **Queue**: Database driver
- **AI**: OpenAI GPT-3.5-turbo
- **Styling**: Custom CSS with BEM methodology
- **Charts**: Chart.js
- **Build Tool**: Vite

## Development

### Running Tests

```bash
php artisan test
```

### Code Style

```bash
php artisan pint
```

### Frontend Development

```bash
# Watch for changes
npm run watch
```

## License

MIT License
