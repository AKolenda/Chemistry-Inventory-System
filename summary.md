# Chemistry Inventory Management System

## Overview

The Chemistry Inventory Management System is a comprehensive digital solution designed specifically for chemistry departments to track, manage, and organize chemical inventories across multiple laboratory spaces. Initially developed for the MRU Chemistry Department, this system provides a scalable and adaptable framework that any academic or commercial chemistry department can adopt for their inventory management needs.

## Core Features

### 1. Chemical Tracking and Management

- **Detailed Chemical Records**: Track chemicals with comprehensive information including name, CAS number, barcode, quantity, bottle size, location, and Safety Data Sheet (SDS) links.
- **Barcode Integration**: Support for barcode scanning via both handheld scanners and mobile camera scanning (using QuaggaJS).
- **Search Functionality**: Robust search capabilities allowing filtering by chemical name, CAS number, barcode, or location.

### 2. Location Management

- **Hierarchical Location Structure**: Organized by lab space, room, cabinet, and shelf for precise inventory location tracking.
- **Dynamic Location Creation**: Create, modify, and manage storage locations with an intuitive interface.
- **Location Transfer**: Easily move chemicals between locations while maintaining accurate historical records.

### 3. Inventory Reconciliation

- **Reconciliation Sessions**: Create structured sessions to verify physical inventory against database records.
- **Missing Item Tracking**: Identify and log missing items with relevant details for follow-up.
- **Recovery Process**: Re-introduce previously missing items back into inventory when found.
- **Reporting**: Generate detailed reconciliation reports for inventory auditing and regulatory compliance.

### 4. User Management & Security

- **Role-based Access Control**: Different permission levels (admin, standard user) for appropriate access control.
- **Action Logging**: Comprehensive logging of all system actions for accountability and audit trails.
- **User Authentication**: Secure login system to protect sensitive inventory data.

### 5. Reporting & Data Export

- **Inventory Reports**: Generate reports on current inventory status across various locations.
- **Missing Items Reports**: Track and report on missing chemicals.
- **Data Export**: Export inventory data in various formats for external use and backup purposes.

## Technical Architecture

### Database Structure

The system uses a MySQL database with a well-structured schema including tables for:

- `chemicals`: Stores information about individual chemical containers
- `locations`: Manages the hierarchical location system
- `users`: Handles user authentication and permissions
- `logs`: Tracks all system actions for auditing
- `reconciliation`: Manages the reconciliation process
- `missing`: Tracks chemicals marked as missing

### Web Application

- **Server-side**: Built with PHP in a modular architecture following MVC patterns
- **Client-side**:
  - Responsive design using Tailwind CSS for mobile and desktop support
  - JavaScript for interactive features and real-time validation
  - QuaggaJS integration for camera-based barcode scanning

### Deployment

- Packaged as a Docker container with LAMP stack (Linux, Apache, MySQL, PHP)
- Designed to work in both online and offline environments for flexibility in laboratory settings

## Workflow Examples

### Adding a New Chemical

1. User logs in to the system
2. Navigates to "Add Chemical" interface
3. Enters or scans chemical details (name, CAS number, barcode)
4. Selects or creates a storage location
5. Specifies quantity and container information
6. Optionally uploads or links SDS information
7. Submits the form to add the chemical to inventory

### Inventory Reconciliation Process

1. User initiates a reconciliation session for a specific lab space
2. System generates a list of chemicals expected to be in that location
3. User physically verifies each chemical, scanning barcodes as they're found
4. Chemicals not found during scanning can be marked as missing
5. Upon completion, user can generate a reconciliation report
6. Missing items are tracked in the system for further action

### Chemical Search and Location

1. User enters search criteria (chemical name, barcode, CAS number)
2. System displays matching chemicals with their locations
3. Results can be filtered by location or other parameters
4. Detailed information about each chemical can be accessed for review

## Extensibility

The system is designed to be highly extensible:

- Additional modules can be integrated for specialized needs
- Database structure supports expansion for tracking additional chemical properties
- API-ready design allows integration with other laboratory systems
- Open architecture allows for customization to meet specific organizational requirements

## Regulatory Compliance

The inventory system helps chemistry departments maintain compliance with:

- Laboratory safety regulations
- Chemical storage requirements
- Inventory auditing requirements
- Documentation standards for hazardous materials

---

This Chemistry Inventory Management System represents a significant advancement in laboratory chemical tracking, providing chemistry departments with the digital tools needed to maintain accurate, efficient, and compliant chemical inventories.
