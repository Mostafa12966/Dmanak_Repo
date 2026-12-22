export const customers = [
  {
    id: 1,
    name: "Ahmed Mohamed",
    phone: "01012345678",
    email: "ahmed@gmail.com"
  },
  {
    id: 2,
    name: "Sara Ali",
    phone: "01023456789",
    email: "sara@gmail.com"
  },
  {
    id: 3,
    name: "Omar Hassan",
    phone: "01034567890",
    email: "omar@gmail.com"
  },
  {
    id: 4,
    name: "Fatma Khaled",
    phone: "01045678901",
    email: "fatma@gmail.com"
  }
];

export const devices = [
  {
    id: 1,
    name: "iPhone 15",
    brand: "Apple",
    model: "iPhone 15"
  },
  {
    id: 2,
    name: "Samsung S24",
    brand: "Samsung",
    model: "S24"
  },
  {
    id: 3,
    name: "iPad Air",
    brand: "Apple",
    model: "iPad Air"
  },
  {
    id: 4,
    name: "Laptop DELL",
    brand: "Dell",
    model: "Inspiron"
  }
];

export const technicians = [
  {
    id: 1,
    name: "Ahmed Magdy",
    phone: "01012345678",
    specialization: "Mobile"
  },
  {
    id: 2,
    name: "Khaled Sami",
    phone: "01023456789",
    specialization: "Laptops"
  },
  {
    id: 3,
    name: "Mohamed Anwar",
    phone: "01034567890",
    specialization: "Phones"
  }
];

export const repairRequests = [
  {
    id: 1001,
    customer: "Ahmed Mohamed",
    device: "iPhone 15",
    status: "Under Repair",
    date: "2026-11-18",
    issue: "Screen replacement",
    cost: 1200
  },
  {
    id: 1002,
    customer: "Sara Ali",
    device: "Laptop DELL",
    status: "Under Inspection",
    date: "2026-11-18",
    issue: "Laptop shuts down randomly",
    cost: 600
  }
];

export const warranties = [
  {
    id: 1,
    device: "iPhone 15",
    until: "2027-11-18",
    status: "Active"
  },
  {
    id: 2,
    device: "Dell Laptop",
    until: "2027-11-18",
    status: "Active"
  },
  {
    id: 3,
    device: "Samsung S24",
    until: "2027-11-17",
    status: "Active"
  }
];