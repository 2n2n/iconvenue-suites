Feature: Audit activity to trace who changed what
  In order to protect bookings, payments and accounts from mistakes and misuse
  As an Admin
  I want to review every change and sign-in, with who did it and what changed

  Background:
    Given a suite "Deluxe Suite" with a regular rate of ₱2,500.00 per night
    And Staff User created a pending booking for "Maria Santos" next week

  Scenario: Admin views activity logs to audit staff actions
    Given Staff User signs in
    And cancels Maria Santos's booking
    When I sign in as an Admin
    And I choose "Activity Log" in the sidebar
    Then I see Staff User, a Staff member, changed the status of Maria Santos's booking
    And I see Staff User, a Staff member, created that booking
    And I see Staff User, a Staff member, signed in
    And I see how many events happened today

  Scenario: Admin filters activity logs to find a booking's history
    Given "Juan Cruz" also has a pending booking next week
    And Staff User recorded a ₱1,000.00 payment on Maria Santos's booking
    And I am signed in as an Admin on the activity log
    When I search for Maria Santos's booking reference
    And I apply the filters
    Then I see that booking being created and its payment being recorded
    But I do not see Juan Cruz's booking
    When I choose the "Bookings" module
    Then I see only that booking's entries
    And I do not see its payment
    When I search for a booking reference that does not exist
    And I apply the filters
    Then I see "No activity matches these filters."

  Scenario: Admin picks an end date before the start date to be told the range is invalid
    Given I am signed in as an Admin on the activity log
    When I set the dates from tomorrow to yesterday
    And I apply the filters
    Then I am told the end date must be on or after the start date

  Scenario: Admin expands a log entry to see what changed
    Given Admin User confirmed Maria Santos's booking with a ₱500.00 discount
    And I am signed in as an Admin on the activity log
    Then the details of that change are hidden
    When I expand the entry "changed the status of booking"
    Then I see the status changed from "Pending" to "Confirmed"
    And I see the total changed from ₱2,500.00 to ₱2,000.00
    And I can open the booking from the entry
    When I collapse the entry
    Then the details are hidden again

  Scenario: Admin sees failed sign-ins to spot unauthorized access
    Given a Guest tries to sign in as "intruder@example.com" with a wrong password
    When I sign in as an Admin
    And I open the activity log
    Then I see 1 failed sign-in in the last 24 hours
    When I choose "Show them"
    Then I see an unknown, not signed-in user failed to sign in as "intruder@example.com"
    And I see only sign-in entries
    And the password that was tried is never shown

  Scenario: Staff is denied the activity log to protect audit data
    Given I am signed in as a Staff member
    Then I do not see "Activity Log" in the sidebar
    When I open the activity log directly
    Then I am refused access
    When I try to export the activity log
    Then I am refused access

  Scenario: Guest opens the activity log to be sent to the staff sign-in
    Given I am not signed in
    When I open the activity log
    Then I see the staff sign-in
