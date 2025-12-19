CREATE DATABASE findit;
DROP DATABASE findit;
USE findit;

CREATE TABLE admin (
    admin_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    PASSWORD VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
SELECT * FROM admin
CREATE TABLE USER (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    user_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone_number VARCHAR(20),
    address TEXT,
    user_password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_login (
    login_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE
);

CREATE TABLE category (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE item_status (
    status_id INT PRIMARY KEY AUTO_INCREMENT,
    applies_to ENUM('lost', 'found'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO item_status (applies_to) VALUES ('lost'), ('found');

CREATE TABLE lost_item (
    lost_item_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT,
    status_id INT NOT NULL,
    description TEXT NOT NULL,
    distinguishing_features TEXT,
    date_lost DATE NOT NULL,
    time_lost TIME,
    location_lost VARCHAR(200) NOT NULL,
    contact_preference ENUM('email', 'phone', 'both') DEFAULT 'both',
    image_urls JSON, -- Store multiple image URLs as JSON array
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES category(category_id) ON DELETE SET NULL,
    FOREIGN KEY (status_id) REFERENCES item_status(status_id)
);

CREATE TABLE found_item (
    found_item_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT,
    status_id INT NOT NULL,
    description TEXT NOT NULL,
    date_found DATE NOT NULL,
    time_found TIME,
    location_found VARCHAR(200) NOT NULL,
    current_location VARCHAR(200) NOT NULL, -- Where the item is currently kept
    contact_preference ENUM('email', 'phone', 'both') DEFAULT 'both',
    image_urls JSON, -- Store multiple image URLs as JSON array
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES category(category_id) ON DELETE SET NULL,
    FOREIGN KEY (status_id) REFERENCES item_status(status_id)
);

CREATE TABLE found_claim (
    claim_id INT PRIMARY KEY AUTO_INCREMENT,
    claimer_user_id INT NOT NULL, -- User who lost the item
    found_item_id INT NOT NULL, -- The item they believe is theirs
    item_owner_user_id INT NOT NULL, -- The user who found the item
    description TEXT NOT NULL,
    proof_image_urls JSON,
    claimer_id_documents JSON,
    found_item_image_urls JSON,
    STATUS ENUM('pending', 'approved', 'rejected', 'cancelled', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (claimer_user_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (found_item_id) REFERENCES found_item(found_item_id) ON DELETE CASCADE,
    FOREIGN KEY (item_owner_user_id) REFERENCES USER(user_id) ON DELETE CASCADE
);
CREATE TABLE lost_claim (
    claim_id INT PRIMARY KEY AUTO_INCREMENT,
    claimer_user_id INT NOT NULL, -- User who found the item
    lost_item_id INT NOT NULL, -- The item they think they found
    item_owner_user_id INT NOT NULL, -- The user who lost the item
    description TEXT NOT NULL,
    proof_image_urls JSON,
    claimer_id_documents JSON,
    lost_item_image_urls JSON,
    STATUS ENUM('pending', 'approved', 'rejected', 'cancelled', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (claimer_user_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (lost_item_id) REFERENCES lost_item(lost_item_id) ON DELETE CASCADE,
    FOREIGN KEY (item_owner_user_id) REFERENCES USER(user_id) ON DELETE CASCADE
);

CREATE TABLE messages ( 
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    lost_item_id INT NULL,
    found_item_id INT NULL,
    lost_claim_id INT NULL,
    found_claim_id INT NULL,
    message_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (sender_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (lost_item_id) REFERENCES lost_item(lost_item_id) ON DELETE CASCADE,
    FOREIGN KEY (found_item_id) REFERENCES found_item(found_item_id) ON DELETE CASCADE,
    FOREIGN KEY (lost_claim_id) REFERENCES lost_claim(claim_id) ON DELETE CASCADE,
    FOREIGN KEY (found_claim_id) REFERENCES found_claim(claim_id) ON DELETE CASCADE,

    CHECK (
        (lost_claim_id IS NULL AND found_claim_id IS NOT NULL) OR
        (lost_claim_id IS NOT NULL AND found_claim_id IS NULL) OR
        (lost_claim_id IS NULL AND found_claim_id IS NULL)
    )
);

CREATE TABLE contact_messages (
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE notification (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    related_type ENUM('lost_item', 'found_item', 'claim', 'message'), -- Added 'message'
    related_id INT, -- This will store the ID of the lost_item, found_item, claim, or message
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    related_lost_item_id INT NULL,
    related_found_item_id INT NULL,
    related_claim_id INT NULL,
    related_message_id INT NULL, -- New column for message ID
    is_read BOOLEAN DEFAULT FALSE,
    action_url VARCHAR(500), -- URL to take action on the notification
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (related_lost_item_id) REFERENCES lost_item(lost_item_id) ON DELETE CASCADE,
    FOREIGN KEY (related_found_item_id) REFERENCES found_item(found_item_id) ON DELETE CASCADE,
    FOREIGN KEY (related_claim_id) REFERENCES claim(claim_id) ON DELETE CASCADE,
    FOREIGN KEY (related_message_id) REFERENCES messages(message_id) ON DELETE CASCADE -- New Foreign Key
);

DELIMITER //

CREATE TRIGGER AfterLostItemInsert
AFTER INSERT ON lost_item
FOR EACH ROW
BEGIN
    INSERT INTO notification (
        user_id,
        related_type,
        related_id,
        title,
        message,
        related_lost_item_id,
        action_url
    )
    VALUES (
        NEW.user_id,                          -- The user who submitted the lost item
        'lost_item',                          -- Type of the related item
        NEW.lost_item_id,                     -- ID of the related item
        'Lost Item Reported Successfully',    -- Notification Title
        CONCAT('Your report for the lost item "', LEFT(NEW.description, 50), IF(LENGTH(NEW.description) > 50, '...', ''), '" has been successfully submitted.'), -- Notification Message
        NEW.lost_item_id,                     -- Specific ID for lost item
        CONCAT('/view_item.php?type=lost&id=', NEW.lost_item_id) -- Example action URL
    );
END;
//

DELIMITER ;

DELIMITER //

CREATE TRIGGER AfterFoundItemInsert
AFTER INSERT ON found_item
FOR EACH ROW
BEGIN
    INSERT INTO notification (
        user_id,
        related_type,
        related_id,
        title,
        message,
        related_found_item_id,
        action_url
    )
    VALUES (
        NEW.user_id,                           -- The user who submitted the found item
        'found_item',                          -- Type of the related item
        NEW.found_item_id,                     -- ID of the related item
        'Found Item Reported Successfully',    -- Notification Title
        CONCAT('Your report for the found item "', LEFT(NEW.description, 50), IF(LENGTH(NEW.description) > 50, '...', ''), '" has been successfully submitted.'), -- Notification Message
        NEW.found_item_id,                     -- Specific ID for found item
        CONCAT('/view_item.php?type=found&id=', NEW.found_item_id) -- Example action URL
    );
END;
//

DELIMITER ;



