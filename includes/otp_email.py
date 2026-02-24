#!/usr/bin/env python3
"""
Dedicated Python script for sending OTP emails for admin signup verification.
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
    format='%(asctime)s - PYTHON OTP - %(levelname)s - %(message)s'
)

def send_otp_email(email, otp):
    """
    Send OTP email using Gmail SMTP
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
        message['Subject'] = 'Your OTP for Ferrys Restobar Admin Signup'
        message['From'] = f'Ferrys Restobar <{SENDER_EMAIL}>'
        message['To'] = RECEIVER_EMAIL

        # HTML content
        html_content = f"""
        <html>
        <body style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <h1 style="color: #333;">Welcome to Ferrys Restobar</h1>
                <h2 style="color: #666;">Admin Account Verification</h2>
            </div>

            <div style="background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0;">
                <h3 style="color: #333; margin-top: 0;">Your One-Time Password (OTP)</h3>
                <div style="font-size: 24px; font-weight: bold; color: #007bff; text-align: center; margin: 20px 0; padding: 15px; background-color: white; border: 2px solid #007bff; border-radius: 5px;">
                    {otp}
                </div>
                <p style="color: #666; margin-bottom: 0;"><strong>This OTP will expire in 10 minutes.</strong></p>
            </div>

            <div style="background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;">
                <p style="margin: 0; color: #856404;">
                    <strong>Security Notice:</strong> If you didn't request this OTP, please ignore this email and contact our support team immediately.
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
        Welcome to Ferrys Restobar

        Your OTP for admin account verification is: {otp}

        This OTP will expire in 10 minutes.

        Security Notice: If you didn't request this OTP, please ignore this email.

        This is an automated message from Ferrys Restobar Admin System.
        """

        # Attach parts
        part1 = MIMEText(text_content, 'plain')
        part2 = MIMEText(html_content, 'html')
        message.attach(part1)
        message.attach(part2)

        # Send email with better error handling and SSL
        try:
            server = smtplib.SMTP_SSL(SMTP_SERVER, 465, timeout=30)
            server.login(SENDER_EMAIL, SENDER_PASSWORD)
            server.sendmail(SENDER_EMAIL, RECEIVER_EMAIL, message.as_string())
            server.quit()
        except smtplib.SMTPConnectError:
            raise Exception("Failed to connect to SMTP server")
        except smtplib.SMTPAuthenticationError:
            raise Exception("SMTP authentication failed - check credentials")
        except smtplib.SMTPException as e:
            raise Exception(f"SMTP error: {str(e)}")

        # Add a small delay to prevent connection issues
        import time
        time.sleep(2)

        logging.info(f"OTP email sent successfully to {email}")
        print("SUCCESS")
        return True

    except Exception as e:
        error_msg = f"Failed to send OTP email to {email}: {str(e)}"
        logging.error(error_msg)
        print(f"FAILED: {error_msg}")
        return False

def main():
    """
    Main function to handle command line arguments
    """
    if len(sys.argv) != 3:
        print("Usage: python otp_email.py <email> <otp>")
        sys.exit(1)

    email = sys.argv[1]
    otp = sys.argv[2]

    # Validate inputs
    if not email or not otp:
        print("FAILED: Email and OTP are required")
        sys.exit(1)

    # Send email
    success = send_otp_email(email, otp)
    sys.exit(0 if success else 1)

if __name__ == '__main__':
    main()
