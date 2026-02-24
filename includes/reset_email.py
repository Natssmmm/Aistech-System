#!/usr/bin/env python3
"""
Dedicated Python script for sending password reset emails for admin accounts.
This script is called from PHP and provides reliable email delivery.
"""

import smtplib
import sys
import json
from email.mime.text import MIMEText
from email.mime.multipart import MIMEMultipart
import logging
import os

# Configure logging
logging.basicConfig(
    filename='../email_log.txt',
    level=logging.INFO,
    format='%(asctime)s - PYTHON RESET - %(levelname)s - %(message)s'
)

def send_reset_email(email, reset_link):
    """
    Send password reset email using Gmail SMTP
    """
    try:
        # Email configuration - Using Gmail SMTP with app password
        SMTP_SERVER = 'smtp.gmail.com'
        SMTP_PORT = 587
        SENDER_EMAIL = 'majorsubjectsession@gmail.com'
        SENDER_PASSWORD = 'wovh ovlj frcy uqlr'
        RECEIVER_EMAIL = email

        # Create message
        message = MIMEMultipart('alternative')
        message['Subject'] = 'Password Reset Request - Ferrys Restobar Admin'
        message['From'] = f'Ferrys Restobar <{SENDER_EMAIL}>'
        message['To'] = RECEIVER_EMAIL

        # HTML content
        html_content = f"""
        <html>
        <body style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <h1 style="color: #333;">Ferrys Restobar</h1>
                <h2 style="color: #dc3545;">Password Reset Request</h2>
            </div>

            <div style="background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0;">
                <h3 style="color: #333; margin-top: 0;">Reset Your Password</h3>
                <p style="color: #666;">We received a request to reset your password for your Ferrys Restobar admin account.</p>
                <p style="color: #666;">Click the button below to reset your password:</p>

                <div style="text-align: center; margin: 30px 0;">
                    <a href="{reset_link}" style="background-color: #dc3545; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;">
                        Reset Password
                    </a>
                </div>

                <p style="color: #666; font-size: 14px;">
                    <strong>This link will expire in 1 hour.</strong>
                </p>

                <p style="color: #666; font-size: 14px;">
                    If the button doesn't work, copy and paste this link into your browser:<br>
                    <a href="{reset_link}" style="color: #007bff; word-break: break-all;">{reset_link}</a>
                </p>
            </div>

            <div style="background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;">
                <p style="margin: 0; color: #856404;">
                    <strong>Security Notice:</strong> If you didn't request this password reset, please ignore this email. Your password will remain unchanged.
                </p>
            </div>

            <div style="background-color: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 5px; margin: 20px 0;">
                <p style="margin: 0; color: #0c5460;">
                    <strong>Need Help?</strong> If you have any questions or need assistance, please contact our support team.
                </p>
            </div>

            <div style="text-align: center; margin-top: 30px; color: #666; font-size: 12px;">
                <p>This is an automated message from Ferrys Restobar Admin System.</p>
                <p>Please do not reply to this email.</p>
            </div>
        </body>
        </html>
        """

        # Plain text content
        text_content = f"""
        Ferrys Restobar - Password Reset Request

        We received a request to reset your password for your Ferrys Restobar admin account.

        To reset your password, click this link:
        {reset_link}

        This link will expire in 1 hour.

        Security Notice: If you didn't request this password reset, please ignore this email.

        This is an automated message from Ferrys Restobar Admin System.
        """

        # Attach parts
        part1 = MIMEText(text_content, 'plain')
        part2 = MIMEText(html_content, 'html')
        message.attach(part1)
        message.attach(part2)

        # Send email
        server = smtplib.SMTP(SMTP_SERVER, SMTP_PORT)
        server.starttls()
        server.login(SENDER_EMAIL, SENDER_PASSWORD)
        server.sendmail(SENDER_EMAIL, RECEIVER_EMAIL, message.as_string())
        server.quit()

        logging.info(f"Password reset email sent successfully to {email}")
        print("SUCCESS")
        return True

    except Exception as e:
        error_msg = f"Failed to send password reset email to {email}: {str(e)}"
        logging.error(error_msg)
        print(f"FAILED: {error_msg}")
        return False

def main():
    """
    Main function to handle command line arguments
    """
    if len(sys.argv) != 3:
        print("Usage: python reset_email.py <email> <reset_link>")
        sys.exit(1)

    email = sys.argv[1]
    reset_link = sys.argv[2]

    # Validate inputs
    if not email or not reset_link:
        print("FAILED: Email and reset link are required")
        sys.exit(1)

    # Send email
    success = send_reset_email(email, reset_link)
    sys.exit(0 if success else 1)

if __name__ == '__main__':
    main()
