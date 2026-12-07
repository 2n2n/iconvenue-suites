Feature: Verify a payment on a past event
  In order to settle the client's account for an event that already happened
  As a Staff member
  I want to record the client's payment without reopening the finished event

  Background:
    Given a suite "Deluxe Suite" with a regular rate of ₱2,500.00 per night
    And "Admin User" encoded a past 2-night stay for "Maria Santos" totalling ₱5,000.00, recorded as Completed

  Scenario: Staff verifies a full payment on a past event to keep it completed
    Given I am signed in as a Staff member
    When I open Maria Santos's booking
    Then I see the booking is "Completed" and "Unpaid"
    When I add a payment and record the full balance of ₱5,000.00 in cash
    Then I see the payment was verified and the past event is fully paid
    And I see the booking is still "Completed"
    And I see the payment status "Paid"
    And the client receives no payment email
