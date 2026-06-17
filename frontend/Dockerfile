# Step 1: Build the Vue application
FROM node:20-alpine AS build-stage

WORKDIR /app

# Copy dependency files
COPY package*.json ./

# Install dependencies
RUN npm install

# Copy application source files
COPY . .

# Build the application
RUN npm run build

# Step 2: Serve application with Nginx
FROM nginx:stable-alpine AS production-stage

# Copy custom Nginx configuration
COPY nginx.conf /etc/nginx/conf.d/default.conf

# Copy built application assets from build-stage
COPY --from=build-stage /app/dist /usr/share/nginx/html

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]
