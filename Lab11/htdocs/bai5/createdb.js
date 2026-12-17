const mongoose = require('mongoose')
mongoose.connect('mongodb://127.0.0.1:27017/webnhom4');

const userSchema = new mongoose.Schema({
  name: String,
  age: Number
})
// tao model
const user = mongoose.model('user', userSchema)

user.create([
  { name: "le", age: 41 },
  { name: "the", age: 22 }
]).then(() => {
  console.log("Da them du lieu thanh cong");
  mongoose.disconnect();
}).catch(err => console.log(err));
