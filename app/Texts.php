<?php
namespace App;

/** Every fixed word on the public website. Editors override them under "Website texts". */
final class Texts
{
    public const GROUPS = [
        'Buttons' => ['Details', 'WhatsApp Us', 'WhatsApp', 'Call', 'Call Now', 'Call Us', 'Get a FREE Quote', 'View details', 'View all services', 'View the service', 'Read More', 'Read Less', 'See More', 'See Less', 'Quick view', 'Full details', 'Close', 'Load more', 'Open', 'Copy', 'Go to form', 'Back to home', 'Previous', 'Next'],
        'Menu, header and footer' => ['overview', 'Overview', 'Our Services', 'More Services', 'WhatsApp us', 'Back to top'],
        'Enquiry form' => ['Business Hours', 'Contact Information', 'Full Name', 'Phone Number', 'Email Address', 'Project Details', 'Please enter your name.', 'Enter at least 8 digits.', 'Enter a valid email.', 'Tell us a little about the job.', 'Sending…', 'Thank you, we received your enquiry.', 'Also send it on WhatsApp', 'Could not send your message.', 'Send it on WhatsApp instead', 'Quote request', 'I need a quote for:', 'Hi, I am interested in', 'Hi, I need a quote in'],
        'Services' => ['All', 'Search a service...', 'Grid', 'List', 'services', 'service', 'No service matches. Try another word.', 'Tap items to add them to your message', 'selected', 'Send', 'Home', 'Services', 'Pricing', 'Process', 'Gallery', 'FAQ', 'in Singapore', 'Our services', 'Select a service to see the problems it solves and what is included.', 'Problems we solve', 'What is included', '+ Add to quote', '✓ Added to quote', 'Previous service', 'Next service', 'Transparent pricing', 'Price guide', 'Service', 'Price', 'On quotation', 'Build your quote', 'Choose a service', 'Price on quotation', 'Continue to quote form', 'Why choose us', 'STEP', 'Help', 'More', 'Explore'],
        'Blog' => ['Blog', 'Search articles...', 'Showing', 'of', 'articles', 'No articles match. Try another word.', 'min read', 'Draft preview', 'On this page', 'What to check', 'Tick the items as you go.', 'Our advice', 'How we help', 'Share:', 'Copy link', 'Copied ✓', 'Copy failed', 'Keep reading'],
        'Contact page' => ['Call us', 'Chat with our team', 'Email', 'Visit', 'What do you need help with?', 'Pick one or more and we add them to the form below.', 'Open now', 'Office closed now'],
        'Videos, FAQ, reviews and other' => ['Slider', 'Watch video', 'Video coming soon', 'Island-wide response', 'Tap to read', 'Search questions...', 'No matching question. WhatsApp us and ask.', 'Verified review', 'View certificate', 'out of 5', '404', 'We could not find that page.', 'Page not found'],
    ];

    /** Words the browser script needs. */
    public const JS = ['See More', 'See Less', 'Read More', 'Read Less', 'WhatsApp Us', 'Send', 'Tap items to add them to your message', 'selected', 'service', 'services', 'No service matches. Try another word.', 'Showing', 'of', 'articles', 'No articles match. Try another word.', 'Video coming soon', 'Island-wide response', 'Copied ✓', 'Copy failed', 'Open now', 'Office closed now', '+ Add to quote', '✓ Added to quote', 'Choose a service', 'Price on quotation', 'I need a quote for:', 'Hi, I am interested in', 'Quote request', 'Sending…', 'Thank you, we received your enquiry.', 'Also send it on WhatsApp', 'Could not send your message.', 'Send it on WhatsApp instead'];
}
